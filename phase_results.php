<?php
$pageTitle = 'Phase Test Results';
require_once 'config.php';
require_once 'functions.php';

$testId  = intval($_GET['test_id'] ?? 0);
$classId = intval($_GET['class_id'] ?? 0);

// ── SAVE RESULTS ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['results'])) {
    $savedCount = 0;
    foreach ($_POST['results'] as $studentId => $subjects) {
        foreach ($subjects as $subjectId => $obtained) {
            $obtained = floatval($obtained);
            $remarks  = trim($_POST['remarks'][$studentId][$subjectId] ?? '');
            $stmt = $conn->prepare("
                INSERT INTO phase_test_results (student_id, phase_test_id, subject_id, obtained_marks, remarks)
                VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE obtained_marks=VALUES(obtained_marks), remarks=VALUES(remarks)
            ");
            $stmt->bind_param('iiiid', $studentId, $testId, $subjectId, $obtained, $obtained);
            // Re-bind properly
            $stmt2 = $conn->prepare("
                INSERT INTO phase_test_results (student_id, phase_test_id, subject_id, obtained_marks, remarks)
                VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE obtained_marks=VALUES(obtained_marks), remarks=VALUES(remarks)
            ");
            $stmt2->bind_param('iiids', $studentId, $testId, $subjectId, $obtained, $remarks);
            $stmt2->execute();
            $savedCount++;
        }
    }
    setFlash('success', "Results saved successfully ($savedCount entries).");
    redirect("phase_results.php?test_id=$testId&class_id=$classId");
}

// ── FETCH TEST INFO ────────────────────────────────────────
$test = null;
if ($testId) {
    $stmt = $conn->prepare("
        SELECT pt.*, c.name AS class_name, t.name AS term_name
        FROM phase_tests pt
        LEFT JOIN classes c ON pt.class_id=c.id
        LEFT JOIN terms t ON pt.term_id=t.id
        WHERE pt.id=?
    ");
    $stmt->bind_param('i', $testId);
    $stmt->execute();
    $test = $stmt->get_result()->fetch_assoc();
}

// All tests for selector
$allTests = $conn->query("
    SELECT pt.id, pt.name, c.name AS class_name, t.name AS term_name
    FROM phase_tests pt
    LEFT JOIN classes c ON pt.class_id=c.id
    LEFT JOIN terms t ON pt.term_id=t.id
    ORDER BY pt.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

$classes = $conn->query("SELECT id,name FROM classes ORDER BY grade")->fetch_all(MYSQLI_ASSOC);

// Students & existing results
$students = [];
$subjects  = [];
$existingResults = [];

if ($testId && $classId) {
    // Get students for the class
    $stmt = $conn->prepare("SELECT id, full_name, roll_no FROM students WHERE class_id=? AND status='active' ORDER BY roll_no");
    $stmt->bind_param('i', $classId);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get subjects for this class (or all if test class_id is null)
    $testClassId = $test['class_id'] ?? $classId;
    $stmt = $conn->prepare("SELECT id, name, code FROM subjects WHERE class_id=? ORDER BY name");
    $stmt->bind_param('i', $testClassId);
    $stmt->execute();
    $subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Existing results
    if ($students && $subjects) {
        $studentIds = implode(',', array_column($students, 'id'));
        $res = $conn->query("
            SELECT student_id, subject_id, obtained_marks, remarks
            FROM phase_test_results
            WHERE phase_test_id=$testId AND student_id IN ($studentIds)
        ");
        while ($row = $res->fetch_assoc()) {
            $existingResults[$row['student_id']][$row['subject_id']] = $row;
        }
    }
}

require_once 'includes/header.php';
?>

<?php echo getFlash(); ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-chart-bar me-2 text-primary"></i>Phase Test Results</h4>
    <small class="text-muted">Enter marks per student per subject</small>
  </div>
  <a href="phase_tests.php" class="btn btn-outline-secondary">
    <i class="fas fa-arrow-left me-1"></i>Back to Tests
  </a>
</div>

<!-- Test & Class Selector -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label fw-semibold">Select Phase Test</label>
        <select name="test_id" class="form-select" onchange="this.form.submit()">
          <option value="">— Choose a Phase Test —</option>
          <?php foreach ($allTests as $at): ?>
          <option value="<?= $at['id'] ?>" <?= $testId==$at['id']?'selected':'' ?>>
            <?= h($at['name']) ?>
            <?php if ($at['class_name']) echo ' ('.$at['class_name'].')'; ?>
            <?php if ($at['term_name']) echo ' — '.$at['term_name']; ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($testId): ?>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Select Class</label>
        <select name="class_id" class="form-select" onchange="this.form.submit()">
          <option value="">— Choose Class —</option>
          <?php foreach ($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $classId==$cl['id']?'selected':'' ?>><?= h($cl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if ($test): ?>
<!-- Test Info Card -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-3 text-center">
        <div class="fw-bold fs-5 text-primary"><?= h($test['name']) ?></div>
        <small class="text-muted">Test Name</small>
      </div>
      <div class="col-md-2 text-center">
        <div class="fw-bold fs-5"><?= $test['total_marks'] ?></div>
        <small class="text-muted">Total Marks</small>
      </div>
      <div class="col-md-2 text-center">
        <div class="fw-bold fs-5 text-success"><?= $test['passing_marks'] ?></div>
        <small class="text-muted">Passing Marks</small>
      </div>
      <div class="col-md-2 text-center">
        <div class="fw-bold"><?= $test['term_name'] ?? '—' ?></div>
        <small class="text-muted">Term</small>
      </div>
      <div class="col-md-3 text-center">
        <div class="fw-bold"><?= $test['test_date'] ? date('d M Y',strtotime($test['test_date'])) : '—' ?></div>
        <small class="text-muted">Test Date</small>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($testId && $classId && !empty($students) && !empty($subjects)): ?>
<form method="POST">
  <div class="card border-0 shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
      <h6 class="mb-0 fw-bold">
        <i class="fas fa-table me-2"></i>
        Marks Entry — <?= h(array_column($classes,'name',null)[array_search($classId,array_column($classes,'id',null))] ?? '') ?>
      </h6>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="fillAll(0)">
          <i class="fas fa-eraser me-1"></i>Clear All
        </button>
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="fas fa-save me-1"></i>Save All Results
        </button>
      </div>
    </div>
    <div class="card-body p-0" style="overflow-x:auto">
      <table class="table table-bordered table-sm mb-0 align-middle" id="resultsTable">
        <thead class="table-dark">
          <tr>
            <th style="min-width:40px">#</th>
            <th style="min-width:180px">Student</th>
            <?php foreach ($subjects as $sub): ?>
            <th class="text-center" style="min-width:110px">
              <?= h($sub['name']) ?>
              <?php if ($sub['code']): ?><br><small class="opacity-75"><?= h($sub['code']) ?></small><?php endif; ?>
            </th>
            <?php endforeach; ?>
            <th class="text-center" style="min-width:80px">Total</th>
            <th class="text-center" style="min-width:70px">Grade</th>
            <th class="text-center" style="min-width:70px">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $i => $student):
            $studentTotal = 0;
            $subCount = count($subjects);
          ?>
          <tr>
            <td class="text-muted"><?= $i+1 ?></td>
            <td>
              <div class="fw-semibold"><?= h($student['full_name']) ?></div>
              <div class="small text-muted"><?= h($student['roll_no']) ?></div>
            </td>
            <?php foreach ($subjects as $sub):
              $existing = $existingResults[$student['id']][$sub['id']] ?? null;
              $val = $existing ? $existing['obtained_marks'] : '';
            ?>
            <td class="text-center">
              <input type="number"
                     name="results[<?= $student['id'] ?>][<?= $sub['id'] ?>]"
                     class="form-control form-control-sm text-center mark-input"
                     style="width:80px;margin:0 auto"
                     min="0" max="<?= $test['total_marks'] ?>"
                     step="0.5"
                     value="<?= h($val) ?>"
                     data-student="<?= $student['id'] ?>"
                     data-total="<?= $test['total_marks'] ?>"
                     data-pass="<?= $test['passing_marks'] ?>">
            </td>
            <?php endforeach; ?>
            <td class="text-center fw-bold" id="total_<?= $student['id'] ?>">—</td>
            <td class="text-center" id="grade_<?= $student['id'] ?>">—</td>
            <td class="text-center" id="status_<?= $student['id'] ?>">—</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer text-end">
      <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1"></i>Save All Results
      </button>
    </div>
  </div>
</form>

<script>
const totalMarks = <?= $test['total_marks'] ?>;
const passingMarks = <?= $test['passing_marks'] ?>;
const subjectCount = <?= count($subjects) ?>;

function updateRow(studentId) {
    const inputs = document.querySelectorAll(`input[data-student="${studentId}"]`);
    let sum = 0, filled = 0;
    inputs.forEach(inp => {
        const v = parseFloat(inp.value);
        if (!isNaN(v) && inp.value !== '') { sum += v; filled++; }
        // Color the input
        if (!isNaN(v) && inp.value !== '') {
            if (v < passingMarks) inp.classList.add('text-danger');
            else inp.classList.remove('text-danger');
        }
    });
    const avgPossible = filled * totalMarks;
    const pct = avgPossible > 0 ? (sum / avgPossible * 100) : 0;
    const grade = getGrade(pct);
    const passed = pct >= (passingMarks / totalMarks * 100);

    document.getElementById(`total_${studentId}`).textContent = filled ? `${sum} / ${filled*totalMarks}` : '—';
    const gradeEl = document.getElementById(`grade_${studentId}`);
    gradeEl.innerHTML = filled ? `<span class="badge bg-${gradeColor(grade)}-subtle text-${gradeColor(grade)}">${grade}</span>` : '—';
    const statusEl = document.getElementById(`status_${studentId}`);
    if (filled)
        statusEl.innerHTML = passed
            ? '<span class="badge bg-success"><i class="fas fa-check"></i> Pass</span>'
            : '<span class="badge bg-danger"><i class="fas fa-times"></i> Fail</span>';
    else statusEl.textContent = '—';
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
    return {A:success,'A+':'success',B:'primary',C:'info',D:'warning',F:'danger'}[g] ?? 'secondary';
}

// Attach listeners
document.querySelectorAll('.mark-input').forEach(inp => {
    inp.addEventListener('input', () => updateRow(inp.dataset.student));
});

// Init
<?php foreach ($students as $student): ?>
updateRow(<?= $student['id'] ?>);
<?php endforeach; ?>

function fillAll(val) {
    document.querySelectorAll('.mark-input').forEach(inp => { inp.value = val; });
    <?php foreach ($students as $student): ?>
    updateRow(<?= $student['id'] ?>);
    <?php endforeach; ?>
}
</script>

<?php elseif ($testId && $classId && empty($students)): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>No active students found in this class.</div>
<?php elseif ($testId && $classId && empty($subjects)): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>No subjects defined for this class. Add subjects first.</div>
<?php elseif ($testId && !$classId): ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Please select a class to enter results.</div>
<?php elseif (!$testId): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body text-center py-5 text-muted">
    <i class="fas fa-vials fa-3x mb-3 d-block"></i>
    Select a phase test above to enter or view results.
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
