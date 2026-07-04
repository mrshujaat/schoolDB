<?php
$pageTitle = 'Phase Tests';
require_once 'config.php';
require_once 'functions.php';

// ── SAVE / DELETE ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $editId      = intval($_POST['edit_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $classId     = intval($_POST['class_id'] ?? 0) ?: null;
        $termId      = intval($_POST['term_id'] ?? 0) ?: null;
        $totalMarks  = intval($_POST['total_marks'] ?? 100);
        $passingMarks= intval($_POST['passing_marks'] ?? 40);
        $testDate    = $_POST['test_date'] ?: null;
        $description = trim($_POST['description'] ?? '');

        if (!$name) { setFlash('danger', 'Test name is required.'); redirect('phase_tests.php'); }

        if ($editId) {
            $stmt = $conn->prepare("UPDATE phase_tests SET name=?,class_id=?,term_id=?,total_marks=?,passing_marks=?,test_date=?,description=? WHERE id=?");
            $stmt->bind_param('siiiissi', $name,$classId,$termId,$totalMarks,$passingMarks,$testDate,$description,$editId);
        } else {
            $stmt = $conn->prepare("INSERT INTO phase_tests (name,class_id,term_id,total_marks,passing_marks,test_date,description) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('siiiiss', $name,$classId,$termId,$totalMarks,$passingMarks,$testDate,$description);
        }
        $stmt->execute();
        setFlash('success', $editId ? 'Phase test updated.' : 'Phase test created successfully.');
        redirect('phase_tests.php');
    }

    if ($action === 'delete') {
        $delId = intval($_POST['del_id'] ?? 0);
        $conn->prepare("DELETE FROM phase_tests WHERE id=?")->execute() || true;
        $stmt = $conn->prepare("DELETE FROM phase_tests WHERE id=?");
        $stmt->bind_param('i', $delId);
        $stmt->execute();
        setFlash('success', 'Phase test deleted.');
        redirect('phase_tests.php');
    }
}

// ── FETCH EDIT DATA ────────────────────────────────────────
$editTest = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM phase_tests WHERE id=?");
    $stmt->bind_param('i', intval($_GET['edit']));
    $stmt->execute();
    $editTest = $stmt->get_result()->fetch_assoc();
}

// ── FILTERS ───────────────────────────────────────────────
$filterClass = intval($_GET['class_id'] ?? 0);
$filterTerm  = intval($_GET['term_id'] ?? 0);

$where  = ['1=1'];
$params = []; $types = '';
if ($filterClass) { $where[] = 'pt.class_id=?'; $params[] = $filterClass; $types .= 'i'; }
if ($filterTerm)  { $where[] = 'pt.term_id=?';  $params[] = $filterTerm;  $types .= 'i'; }
$whereStr = implode(' AND ', $where);

$sql = "SELECT pt.*, c.name AS class_name, t.name AS term_name,
        (SELECT COUNT(*) FROM phase_test_results ptr WHERE ptr.phase_test_id=pt.id) AS result_count
        FROM phase_tests pt
        LEFT JOIN classes c ON pt.class_id=c.id
        LEFT JOIN terms t ON pt.term_id=t.id
        WHERE $whereStr
        ORDER BY pt.created_at DESC";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$classes = $conn->query("SELECT id,name FROM classes ORDER BY grade")->fetch_all(MYSQLI_ASSOC);
$terms   = $conn->query("SELECT id,name FROM terms ORDER BY id")->fetch_all(MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<?php echo getFlash(); ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-vials me-2 text-primary"></i>Phase Tests</h4>
    <small class="text-muted">Create and manage customizable phase / unit tests</small>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#testModal">
    <i class="fas fa-plus me-1"></i>New Phase Test
  </button>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body py-2">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Class</label>
        <select name="class_id" class="form-select form-select-sm">
          <option value="">All Classes</option>
          <?php foreach ($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $filterClass==$cl['id']?'selected':'' ?>><?= h($cl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Term</label>
        <select name="term_id" class="form-select form-select-sm">
          <option value="">All Terms</option>
          <?php foreach ($terms as $t): ?>
          <option value="<?= $t['id'] ?>" <?= $filterTerm==$t['id']?'selected':'' ?>><?= h($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="phase_tests.php" class="btn btn-outline-secondary btn-sm ms-1">Clear</a>
      </div>
    </form>
  </div>
</div>

<!-- Stats row -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="fs-3 fw-bold text-primary"><?= count($tests) ?></div>
        <small class="text-muted">Phase Tests <?= ($filterClass||$filterTerm)?'(Filtered)':'' ?></small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="fs-3 fw-bold text-success"><?= array_sum(array_column($tests,'result_count')) ?></div>
        <small class="text-muted">Total Results Entered</small>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="fs-3 fw-bold text-secondary"><?= count($classes) ?></div>
        <small class="text-muted">Classes</small>
      </div>
    </div>
  </div>
</div>

<!-- Tests Table -->
<?php if (empty($tests)): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body text-center py-6">
    <i class="fas fa-vials fa-3x text-muted mb-3 d-block"></i>
    <p class="text-muted">No phase tests yet. Create your first one!</p>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#testModal">
      <i class="fas fa-plus me-1"></i>Create Phase Test
    </button>
  </div>
</div>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($tests as $test):
    $pct = $test['passing_marks']/$test['total_marks']*100;
  ?>
  <div class="col-md-6 col-xl-4">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between mb-2">
          <div>
            <h6 class="fw-bold mb-1"><?= h($test['name']) ?></h6>
            <?php if ($test['term_name']): ?>
            <span class="badge bg-primary-subtle text-primary"><?= h($test['term_name']) ?></span>
            <?php endif; ?>
            <?php if ($test['class_name']): ?>
            <span class="badge bg-secondary-subtle text-secondary ms-1"><?= h($test['class_name']) ?></span>
            <?php else: ?>
            <span class="badge bg-info-subtle text-info ms-1">All Classes</span>
            <?php endif; ?>
          </div>
          <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
              <i class="fas fa-ellipsis-v"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="phase_results.php?test_id=<?= $test['id'] ?>">
                <i class="fas fa-edit me-2 text-primary"></i>Enter Results</a></li>
              <li><a class="dropdown-item" href="?edit=<?= $test['id'] ?>" id="editBtn<?= $test['id'] ?>">
                <i class="fas fa-pen me-2 text-warning"></i>Edit Test</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="POST" onsubmit="return confirm('Delete this phase test and all its results?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="del_id" value="<?= $test['id'] ?>">
                  <button type="submit" class="dropdown-item text-danger">
                    <i class="fas fa-trash me-2"></i>Delete
                  </button>
                </form>
              </li>
            </ul>
          </div>
        </div>

        <div class="row g-2 mt-1">
          <div class="col-6">
            <div class="bg-light rounded p-2 text-center">
              <div class="fw-bold fs-5 text-primary"><?= $test['total_marks'] ?></div>
              <div class="small text-muted">Total Marks</div>
            </div>
          </div>
          <div class="col-6">
            <div class="bg-light rounded p-2 text-center">
              <div class="fw-bold fs-5 text-success"><?= $test['passing_marks'] ?></div>
              <div class="small text-muted">Pass Marks</div>
            </div>
          </div>
        </div>

        <div class="mt-3">
          <div class="d-flex justify-content-between mb-1">
            <small class="text-muted">Pass Threshold</small>
            <small class="fw-semibold"><?= number_format($pct) ?>%</small>
          </div>
          <div class="progress" style="height:6px">
            <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
          </div>
        </div>

        <div class="d-flex justify-content-between mt-3 pt-2 border-top">
          <?php if ($test['test_date']): ?>
          <small class="text-muted"><i class="far fa-calendar me-1"></i><?= date('d M Y', strtotime($test['test_date'])) ?></small>
          <?php else: ?>
          <small class="text-muted">No date set</small>
          <?php endif; ?>
          <small class="text-success fw-semibold">
            <i class="fas fa-chart-bar me-1"></i><?= $test['result_count'] ?> results
          </small>
        </div>

        <?php if ($test['description']): ?>
        <div class="mt-2 small text-muted border-top pt-2">
          <?= h(mb_substr($test['description'],0,80)) ?><?= mb_strlen($test['description'])>80?'…':'' ?>
        </div>
        <?php endif; ?>

      </div>
      <div class="card-footer bg-transparent">
        <a href="phase_results.php?test_id=<?= $test['id'] ?>" class="btn btn-primary btn-sm w-100">
          <i class="fas fa-keyboard me-1"></i>Enter / View Results
        </a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>


<!-- Create/Edit Modal -->
<div class="modal fade" id="testModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="edit_id" value="<?= $editTest['id'] ?? 0 ?>">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title">
            <i class="fas fa-vials me-2"></i>
            <?= $editTest ? 'Edit Phase Test' : 'Create Phase Test' ?>
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Test Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required
                   value="<?= h($editTest['name'] ?? '') ?>"
                   placeholder="e.g. Phase Test 1, Mid-Term Quiz, Weekly Assessment">
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Class</label>
              <select name="class_id" class="form-select">
                <option value="">All Classes</option>
                <?php foreach ($classes as $cl): ?>
                <option value="<?= $cl['id'] ?>" <?= ($editTest['class_id']??0)==$cl['id']?'selected':'' ?>><?= h($cl['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Term</label>
              <select name="term_id" class="form-select">
                <option value="">No Term</option>
                <?php foreach ($terms as $t): ?>
                <option value="<?= $t['id'] ?>" <?= ($editTest['term_id']??0)==$t['id']?'selected':'' ?>><?= h($t['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Total Marks</label>
              <input type="number" name="total_marks" class="form-control" min="1" max="1000"
                     value="<?= $editTest['total_marks'] ?? 100 ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Passing Marks</label>
              <input type="number" name="passing_marks" class="form-control" min="0" max="1000"
                     value="<?= $editTest['passing_marks'] ?? 40 ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Test Date</label>
              <input type="date" name="test_date" class="form-control"
                     value="<?= $editTest['test_date'] ?? '' ?>">
            </div>
          </div>
          <div class="mb-0 mt-3">
            <label class="form-label fw-semibold">Description / Instructions</label>
            <textarea name="description" class="form-control" rows="2"
                      placeholder="Optional description..."><?= h($editTest['description'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save me-1"></i><?= $editTest ? 'Update Test' : 'Create Test' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if ($editTest): ?>
<script>
// Auto-open modal if editing
document.addEventListener('DOMContentLoaded', () => {
  new bootstrap.Modal(document.getElementById('testModal')).show();
});
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
