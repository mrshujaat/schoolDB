<?php
$pageTitle = 'Term Results';
require_once 'config.php';
require_once 'functions.php';

$termId  = intval($_GET['term_id'] ?? 0);
$classId = intval($_GET['class_id'] ?? 0);

// ── SAVE RESULTS ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['results'])) {
    $savedCount = 0;
    foreach ($_POST['results'] as $studentId => $subjects) {
        foreach ($subjects as $subjectId => $data) {
            $obtained   = floatval($data['marks'] ?? 0);
            $total      = intval($data['total'] ?? 100);
            $remarks    = trim($data['remarks'] ?? '');
            $pct        = $total > 0 ? ($obtained / $total * 100) : 0;
            $isPass     = $pct >= intval($_POST['passing_pct'] ?? 40) ? 1 : 0;
            $grade      = getGrade($pct);

            $stmt = $conn->prepare("
                INSERT INTO term_results (student_id, term_id, subject_id, total_marks, obtained_marks, is_pass, grade, remarks)
                VALUES (?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE total_marks=VALUES(total_marks), obtained_marks=VALUES(obtained_marks),
                                        is_pass=VALUES(is_pass), grade=VALUES(grade), remarks=VALUES(remarks)
            ");
            $stmt->bind_param('iiidisss', $studentId, $termId, $subjectId, $total, $obtained, $isPass, $grade, $remarks);
            $stmt->execute();
            $savedCount++;
        }
    }

    // If this is Term 3 (final), run promotion logic
    $termInfo = null;
    $tStmt = $conn->prepare("SELECT * FROM terms WHERE id=?");
    $tStmt->bind_param('i', $termId);
    $tStmt->execute();
    $termInfo = $tStmt->get_result()->fetch_assoc();

    if ($termInfo && strpos(strtolower($termInfo['name']), '3') !== false
        || ($termInfo && strpos(strtolower($termInfo['name']), 'final') !== false)) {
        // Run promotion for all students in this class
        $passingPct = intval($_POST['passing_pct'] ?? 40);
        $sStmt = $conn->prepare("SELECT id FROM students WHERE class_id=? AND status='active'");
        $sStmt->bind_param('i', $classId);
        $sStmt->execute();
        $studentsToProcess = $sStmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($studentsToProcess as $sp) {
            // Check all subjects passed
            $rStmt = $conn->prepare("
                SELECT COUNT(*) as total, SUM(is_pass) as passed
                FROM term_results WHERE student_id=? AND term_id=?
            ");
            $rStmt->bind_param('ii', $sp['id'], $termId);
            $rStmt->execute();
            $rr = $rStmt->get_result()->fetch_assoc();
            $allPassed = $rr['total'] > 0 && $rr['passed'] >= $rr['total'];
        }
    }

    setFlash('success', "Results saved successfully ($savedCount entries).");
    redirect("term_results.php?term_id=$termId&class_id=$classId");
}

// ── PROMOTE CLASS ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'promote') {
    $termIdP  = intval($_POST['term_id'] ?? 0);
    $classIdP = intval($_POST['class_id'] ?? 0);
    $passingPct = intval($_POST['passing_pct'] ?? 40);

    // Get next class
    $nextClassStmt = $conn->prepare("SELECT id FROM classes WHERE grade = (SELECT grade+1 FROM classes WHERE id=?) LIMIT 1");
    $nextClassStmt->bind_param('i', $classIdP);
    $nextClassStmt->execute();
    $nextClass = $nextClassStmt->get_result()->fetch_assoc();

    $sStmt = $conn->prepare("SELECT id, full_name FROM students WHERE class_id=? AND status='active'");
    $sStmt->bind_param('i', $classIdP);
    $sStmt->execute();
    $studentsToPromote = $sStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $promoted = $failed = 0;
    foreach ($studentsToPromote as $sp) {
        $rStmt = $conn->prepare("
            SELECT COUNT(*) as total, SUM(CASE WHEN is_pass=1 THEN 1 ELSE 0 END) as passed
            FROM term_results WHERE student_id=? AND term_id=?
        ");
        $rStmt->bind_param('ii', $sp['id'], $termIdP);
        $rStmt->execute();
        $rr = $rStmt->get_result()->fetch_assoc();

        if ($rr['total'] > 0 && $rr['passed'] >= $rr['total']) {
            // Passed — promote to next class if available
            if ($nextClass) {
                $upStmt = $conn->prepare("UPDATE students SET class_id=? WHERE id=?");
                $upStmt->bind_param('ii', $nextClass['id'], $sp['id']);
                $upStmt->execute();
            }
            $promoted++;
        } else {
            // Failed — mark as failed (keep in same class)
            $failed++;
        }
    }

    setFlash('success', "Promotion complete: $promoted students promoted, $failed students failed/retained.");
    redirect("term_results.php?term_id=$termIdP&class_id=$classIdP");
}

// ── FETCH DATA ─────────────────────────────────────────────
$terms   = $conn->query("SELECT * FROM terms ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$classes = $conn->query("SELECT id,name,grade FROM classes ORDER BY grade")->fetch_all(MYSQLI_ASSOC);

$termInfo = null;
if ($termId) {
    $stmt = $conn->prepare("SELECT * FROM terms WHERE id=?");
    $stmt->bind_param('i', $termId);
    $stmt->execute();
    $termInfo = $stmt->get_result()->fetch_assoc();
}

$students = [];
$subjects  = [];
$existingResults = [];

if ($termId && $classId) {
    $stmt = $conn->prepare("SELECT id,full_name,roll_no FROM students WHERE class_id=? AND status='active' ORDER BY roll_no");
    $stmt->bind_param('i', $classId);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt = $conn->prepare("SELECT id,name,code FROM subjects WHERE class_id=? ORDER BY name");
    $stmt->bind_param('i', $classId);
    $stmt->execute();
    $subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if ($students) {
        $sIds = implode(',', array_column($students,'id'));
        $res = $conn->query("SELECT * FROM term_results WHERE term_id=$termId AND student_id IN ($sIds)");
        while ($row = $res->fetch_assoc()) {
            $existingResults[$row['student_id']][$row['subject_id']] = $row;
        }
    }
}

$passingPct = intval($termInfo['passing_percentage'] ?? 40);

// Summary: how many pass/fail per student
$studentSummary = [];
if ($existingResults) {
    foreach ($existingResults as $sId => $subResults) {
        $total = count($subResults);
        $passed = count(array_filter($subResults, fn($r) => $r['is_pass']));
        $totalObt = array_sum(array_column($subResults,'obtained_marks'));
        $totalMax = array_sum(array_column($subResults,'total_marks'));
        $pct = $totalMax > 0 ? round($totalObt/$totalMax*100, 1) : 0;
        $studentSummary[$sId] = ['total'=>$total,'passed'=>$passed,'pct'=>$pct,'allPass'=>$passed>=$total&&$total>0];
    }
}

$isFinalTerm = $termInfo && (strpos(strtolower($termInfo['name']),'3') !== false || strpos(strtolower($termInfo['name']),'final') !== false);

require_once 'includes/header.php';
?>

<?php echo getFlash(); ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-graduation-cap me-2 text-success"></i>Term Results</h4>
    <small class="text-muted">Enter marks by term, class, and subject</small>
  </div>
  <a href="phase_tests.php" class="btn btn-outline-secondary">
    <i class="fas fa-vials me-1"></i>Phase Tests
  </a>
</div>

<!-- Selectors -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Term</label>
        <select name="term_id" class="form-select" onchange="this.form.submit()">
          <option value="">— Select Term —</option>
          <?php foreach ($terms as $t): ?>
          <option value="<?= $t['id'] ?>" <?= $termId==$t['id']?'selected':'' ?>>
            <?= h($t['name']) ?>
            <?php if ($t['start_date'] && $t['end_date']): ?>
              (<?= date('M Y',strtotime($t['start_date'])) ?> – <?= date('M Y',strtotime($t['end_date'])) ?>)
            <?php endif; ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($termId): ?>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Class</label>
        <select name="class_id" class="form-select" onchange="this.form.submit()">
          <option value="">— Select Class —</option>
          <?php foreach ($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $classId==$cl['id']?'selected':'' ?>><?= h($cl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if ($termInfo): ?>
<!-- Term Summary Card -->
<div class="card border-0 shadow-sm mb-4
    <?= $isFinalTerm ? 'border-warning border-2' : '' ?>">
  <div class="card-body">
    <div class="row g-3 align-items-center">
      <div class="col-md-3 text-center">
        <div class="fs-5 fw-bold <?= $isFinalTerm ? 'text-warning' : 'text-primary' ?>">
          <?= h($termInfo['name']) ?>
          <?php if ($isFinalTerm): ?>
          <span class="badge bg-warning text-dark ms-2">FINAL</span>
          <?php endif; ?>
        </div>
        <small class="text-muted">Current Term</small>
      </div>
      <div class="col-md-2 text-center">
        <div class="fw-bold"><?= $passingPct ?>%</div>
        <small class="text-muted">Passing %</small>
      </div>
      <?php if ($termInfo['start_date']): ?>
      <div class="col-md-3 text-center">
        <div class="fw-bold"><?= date('d M Y',strtotime($termInfo['start_date'])) ?></div>
        <small class="text-muted">Start Date</small>
      </div>
      <?php endif; ?>
      <?php if ($termInfo['end_date']): ?>
      <div class="col-md-3 text-center">
        <div class="fw-bold"><?= date('d M Y',strtotime($termInfo['end_date'])) ?></div>
        <small class="text-muted">End Date</small>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($isFinalTerm): ?>
    <div class="mt-3 alert alert-warning mb-0 py-2">
      <i class="fas fa-star me-2"></i>
      <strong>Final Term:</strong> Results determine student pass/fail and class promotion.
      Use the "Promote Students" button after entering all results.
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($termId && $classId && !empty($students) && !empty($subjects)): ?>

<!-- Pass/Fail summary -->
<?php if (!empty($studentSummary)): ?>
<div class="row g-3 mb-4">
  <?php
  $passCount = count(array_filter($studentSummary, fn($s) => $s['allPass']));
  $failCount = count(array_filter($studentSummary, fn($s) => !$s['allPass'] && $s['total']>0));
  ?>
  <div class="col-md-3"><div class="card border-0 shadow-sm text-center">
    <div class="card-body"><div class="fs-3 fw-bold text-success"><?= $passCount ?></div><small>Passed</small></div>
  </div></div>
  <div class="col-md-3"><div class="card border-0 shadow-sm text-center">
    <div class="card-body"><div class="fs-3 fw-bold text-danger"><?= $failCount ?></div><small>Failed</small></div>
  </div></div>
  <div class="col-md-3"><div class="card border-0 shadow-sm text-center">
    <div class="card-body"><div class="fs-3 fw-bold text-secondary"><?= count($students) - count($studentSummary) ?></div><small>Not Entered</small></div>
  </div></div>
  <div class="col-md-3"><div class="card border-0 shadow-sm text-center">
    <div class="card-body"><div class="fs-3 fw-bold text-primary"><?= count($students) ?></div><small>Total Students</small></div>
  </div></div>
</div>
<?php endif; ?>

<!-- Results Entry Form -->
<form method="POST">
  <input type="hidden" name="passing_pct" value="<?= $passingPct ?>">
  <div class="card border-0 shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
      <h6 class="mb-0 fw-bold">
        <i class="fas fa-edit me-2"></i>Marks Entry
      </h6>
      <button type="submit" class="btn btn-success btn-sm">
        <i class="fas fa-save me-1"></i>Save Results
      </button>
    </div>
    <div class="card-body p-0" style="overflow-x:auto">
      <table class="table table-bordered table-sm mb-0 align-middle">
        <thead class="table-dark">
          <tr>
            <th style="min-width:40px">#</th>
            <th style="min-width:180px">Student</th>
            <?php foreach ($subjects as $sub): ?>
            <th class="text-center" style="min-width:120px">
              <?= h($sub['name']) ?>
              <?php if ($sub['code']): ?><br><small class="opacity-75"><?= h($sub['code']) ?></small><?php endif; ?>
            </th>
            <?php endforeach; ?>
            <th class="text-center" style="min-width:90px">Overall %</th>
            <th class="text-center" style="min-width:75px">Grade</th>
            <th class="text-center" style="min-width:80px">Verdict</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $i => $student): ?>
          <tr>
            <td class="text-muted"><?= $i+1 ?></td>
            <td>
              <a href="student_view.php?id=<?= $student['id'] ?>" class="fw-semibold text-decoration-none">
                <?= h($student['full_name']) ?>
              </a>
              <div class="small text-muted"><?= h($student['roll_no']) ?></div>
            </td>
            <?php foreach ($subjects as $sub):
              $existing = $existingResults[$student['id']][$sub['id']] ?? null;
            ?>
            <td class="text-center p-1">
              <div class="d-flex flex-column gap-1 align-items-center">
                <input type="number"
                       name="results[<?= $student['id'] ?>][<?= $sub['id'] ?>][marks]"
                       class="form-control form-control-sm text-center mark-inp"
                       style="width:75px"
                       min="0" max="<?= $existing['total_marks'] ?? 100 ?>"
                       step="0.5"
                       value="<?= $existing ? h($existing['obtained_marks']) : '' ?>"
                       data-student="<?= $student['id'] ?>"
                       data-total="<?= $existing['total_marks'] ?? 100 ?>"
                       data-pass="<?= $passingPct ?>">
                <input type="hidden"
                       name="results[<?= $student['id'] ?>][<?= $sub['id'] ?>][total]"
                       value="<?= $existing['total_marks'] ?? 100 ?>">
                <?php if ($existing): ?>
                <span class="badge <?= $existing['is_pass'] ? 'bg-success' : 'bg-danger' ?>"
                      style="font-size:9px">
                  <?= $existing['is_pass'] ? 'P' : 'F' ?>
                </span>
                <?php endif; ?>
              </div>
            </td>
            <?php endforeach; ?>
            <td class="text-center fw-bold" id="tr_pct_<?= $student['id'] ?>">
              <?php
              $s = $studentSummary[$student['id']] ?? null;
              echo $s ? $s['pct'].'%' : '—';
              ?>
            </td>
            <td class="text-center" id="tr_grade_<?= $student['id'] ?>">
              <?php if ($s): ?>
              <span class="badge bg-<?= gradeColor(getGrade($s['pct'])) ?>-subtle text-<?= gradeColor(getGrade($s['pct'])) ?>">
                <?= getGrade($s['pct']) ?>
              </span>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="text-center" id="tr_verdict_<?= $student['id'] ?>">
              <?php if ($s && $s['total']>0): ?>
              <span class="badge <?= $s['allPass'] ? 'bg-success' : 'bg-danger' ?>">
                <?= $s['allPass'] ? 'PASS' : 'FAIL' ?>
              </span>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
      <small class="text-muted">Passing percentage: <?= $passingPct ?>% per subject</small>
      <button type="submit" class="btn btn-success">
        <i class="fas fa-save me-1"></i>Save All Results
      </button>
    </div>
  </div>
</form>

<!-- Promote button for Final Term -->
<?php if ($isFinalTerm && !empty($studentSummary)): ?>
<div class="card border-warning border-2 shadow-sm mt-4">
  <div class="card-body">
    <div class="d-flex align-items-center justify-content-between">
      <div>
        <h6 class="fw-bold text-warning mb-1"><i class="fas fa-level-up-alt me-2"></i>Final Term — Promote Students</h6>
        <small class="text-muted">
          Students who passed all subjects will be moved to the next class.<br>
          Failed students remain in the current class.
          <?php
          $nextCl = null;
          $classGrade = array_column($classes,'grade','id')[$classId] ?? null;
          if ($classGrade) {
              foreach ($classes as $cl) {
                  if ($cl['grade'] == $classGrade+1) { $nextCl = $cl; break; }
              }
          }
          if ($nextCl) echo "Next class: <strong>{$nextCl['name']}</strong>";
          else echo "<strong class='text-danger'>This is Class 10 — promotion goes to Alumni/Graduated.</strong>";
          ?>
        </small>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="promote">
        <input type="hidden" name="term_id" value="<?= $termId ?>">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <input type="hidden" name="passing_pct" value="<?= $passingPct ?>">
        <button type="submit" class="btn btn-warning fw-bold"
                onclick="return confirm('Promote students based on Term <?= h($termInfo['name']) ?> results? This will update class assignments.')">
          <i class="fas fa-rocket me-2"></i>Promote Students
        </button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const passingPct = <?= $passingPct ?>;

function updateTermRow(studentId) {
    const inputs = document.querySelectorAll(`.mark-inp[data-student="${studentId}"]`);
    let sumObt = 0, sumTotal = 0, filled = 0;
    inputs.forEach(inp => {
        const v = parseFloat(inp.value);
        const t = parseFloat(inp.dataset.total || 100);
        if (!isNaN(v) && inp.value !== '') {
            sumObt += v; sumTotal += t; filled++;
            const pct = v/t*100;
            inp.style.borderColor = pct < passingPct ? '#ef4444' : '#10b981';
        } else {
            inp.style.borderColor = '';
        }
    });

    const overall = sumTotal > 0 ? Math.round(sumObt/sumTotal*100*10)/10 : 0;
    const grade = getGrade(overall);

    const pctEl = document.getElementById(`tr_pct_${studentId}`);
    const gradeEl = document.getElementById(`tr_grade_${studentId}`);
    const vEl = document.getElementById(`tr_verdict_${studentId}`);

    if (filled) {
        pctEl.textContent = overall + '%';
        const gc = gradeColor(grade);
        gradeEl.innerHTML = `<span class="badge bg-${gc}-subtle text-${gc}">${grade}</span>`;
        const pass = overall >= passingPct;
        vEl.innerHTML = pass
            ? '<span class="badge bg-success">PASS</span>'
            : '<span class="badge bg-danger">FAIL</span>';
    } else {
        pctEl.textContent = '—';
        gradeEl.textContent = '—';
        vEl.textContent = '—';
    }
}

function getGrade(pct) {
    if (pct >= 90) return 'A+';
    if (pct >= 80) return 'A';
    if (pct >= 70) return 'B';
    if (pct >= 60) return 'C';
    if (pct >= 50) return 'D';
    return 'F';
}
function gradeColor(g) {
    const m = {'A+':'success','A':'success','B':'primary','C':'info','D':'warning','F':'danger'};
    return m[g] ?? 'secondary';
}

document.querySelectorAll('.mark-inp').forEach(inp =>
    inp.addEventListener('input', () => updateTermRow(inp.dataset.student))
);
</script>

<?php elseif ($termId && $classId && empty($students)): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>No active students in this class.</div>
<?php elseif ($termId && $classId && empty($subjects)): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>No subjects defined for this class.</div>
<?php elseif ($termId && !$classId): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Please select a class.</div>
<?php else: ?>
<div class="card border-0 shadow-sm">
  <div class="card-body text-center py-5 text-muted">
    <i class="fas fa-graduation-cap fa-3x mb-3 d-block"></i>
    Select a term to view and enter results.
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
