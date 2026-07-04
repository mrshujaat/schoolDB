<?php
$pageTitle = 'Curriculum';
require_once 'config.php';
require_once 'functions.php';

$academicYear = getSetting('academic_year', '2024-25');

// ── SAVE ROW ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['curriculum'])) {
    $classId  = intval($_POST['class_id'] ?? 0);
    $acYear   = trim($_POST['academic_year'] ?? $academicYear);
    $saved    = 0;

    foreach ($_POST['curriculum'] as $subjectId => $fields) {
        $bookTitle  = trim($fields['book_title'] ?? '');
        $author     = trim($fields['author'] ?? '');
        $publisher  = trim($fields['publisher'] ?? '');
        $edition    = trim($fields['edition'] ?? '');
        $chapters   = trim($fields['chapters'] ?? '');
        $notes      = trim($fields['notes'] ?? '');

        // Upsert
        $stmt = $conn->prepare("
            INSERT INTO curriculum (class_id, subject_id, academic_year, book_title, author, publisher, edition, chapters, notes)
            VALUES (?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                book_title=VALUES(book_title), author=VALUES(author), publisher=VALUES(publisher),
                edition=VALUES(edition), chapters=VALUES(chapters), notes=VALUES(notes)
        ");
        // Need UNIQUE key — ensure setup.sql has it
        $stmt->bind_param('iisssssss', $classId, $subjectId, $acYear, $bookTitle, $author, $publisher, $edition, $chapters, $notes);
        $stmt->execute();
        $saved++;
    }

    setFlash('success', "Curriculum saved for $saved subjects.");
    redirect("curriculum.php?class_id=$classId&academic_year=".urlencode($acYear));
}

// ── SAVE NEW SUBJECT ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_subject') {
    $classId  = intval($_POST['class_id'] ?? 0);
    $name     = trim($_POST['subject_name'] ?? '');
    $code     = trim($_POST['subject_code'] ?? '');
    if ($classId && $name) {
        $stmt = $conn->prepare("INSERT INTO subjects (class_id, name, code) VALUES (?,?,?)");
        $stmt->bind_param('iss', $classId, $name, $code);
        $stmt->execute();
        setFlash('success', "Subject \"$name\" added.");
    }
    redirect("curriculum.php?class_id=$classId");
}

// ── DELETE SUBJECT ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_subject') {
    $subjectId = intval($_POST['subject_id'] ?? 0);
    $classId   = intval($_POST['class_id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM subjects WHERE id=?");
    $stmt->bind_param('i', $subjectId);
    $stmt->execute();
    setFlash('success', 'Subject removed.');
    redirect("curriculum.php?class_id=$classId");
}

// ── FETCH DATA ─────────────────────────────────────────────
$classId   = intval($_GET['class_id'] ?? 0);
$acYear    = trim($_GET['academic_year'] ?? $academicYear);

$classes   = $conn->query("SELECT id,name,grade FROM classes ORDER BY grade")->fetch_all(MYSQLI_ASSOC);
$subjects  = [];
$currRows  = [];

if ($classId) {
    $stmt = $conn->prepare("SELECT id,name,code FROM subjects WHERE class_id=? ORDER BY name");
    $stmt->bind_param('i', $classId);
    $stmt->execute();
    $subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if ($subjects) {
        $subIds = implode(',', array_column($subjects,'id'));
        $res = $conn->query("
            SELECT * FROM curriculum
            WHERE class_id=$classId AND academic_year='{$conn->real_escape_string($acYear)}'
            AND subject_id IN ($subIds)
        ");
        while ($row = $res->fetch_assoc()) {
            $currRows[$row['subject_id']] = $row;
        }
    }
}

require_once 'includes/header.php';
?>

<?php echo getFlash(); ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-book-open me-2 text-primary"></i>Curriculum</h4>
    <small class="text-muted">Manage books, syllabi, and subjects per class</small>
  </div>
</div>

<!-- Selectors -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Select Class</label>
        <select name="class_id" class="form-select" onchange="this.form.submit()">
          <option value="">— Choose Class —</option>
          <?php foreach ($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $classId==$cl['id']?'selected':'' ?>><?= h($cl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($classId): ?>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Academic Year</label>
        <input type="text" name="academic_year" class="form-control"
               value="<?= h($acYear) ?>" placeholder="e.g. 2024-25">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary btn-sm w-100">Load</button>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if ($classId): ?>

<!-- Class header + Add Subject -->
<div class="d-flex align-items-center justify-content-between mb-3">
  <h5 class="fw-bold mb-0">
    <?php
    $className = '';
    foreach ($classes as $cl) { if ($cl['id']==$classId) { $className = $cl['name']; break; } }
    echo h($className);
    ?> — <?= h($acYear) ?>
    <span class="badge bg-primary ms-2"><?= count($subjects) ?> Subjects</span>
  </h5>
  <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
    <i class="fas fa-plus me-1"></i>Add Subject
  </button>
</div>

<?php if (empty($subjects)): ?>
<div class="card border-0 shadow-sm">
  <div class="card-body text-center py-5 text-muted">
    <i class="fas fa-book fa-3x mb-3 d-block"></i>
    No subjects for this class yet.
    <button class="btn btn-primary btn-sm mt-3 d-block mx-auto" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
      <i class="fas fa-plus me-1"></i>Add First Subject
    </button>
  </div>
</div>
<?php else: ?>

<form method="POST">
  <input type="hidden" name="class_id" value="<?= $classId ?>">
  <input type="hidden" name="academic_year" value="<?= h($acYear) ?>">

  <?php foreach ($subjects as $sub):
    $curr = $currRows[$sub['id']] ?? [];
  ?>
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header d-flex align-items-center justify-content-between py-2">
      <h6 class="mb-0 fw-bold">
        <i class="fas fa-book-open me-2 text-primary"></i>
        <?= h($sub['name']) ?>
        <?php if ($sub['code']): ?>
        <span class="badge bg-secondary-subtle text-secondary ms-2"><?= h($sub['code']) ?></span>
        <?php endif; ?>
      </h6>
      <form method="POST" class="d-inline"
            onsubmit="return confirm('Remove subject <?= h(addslashes($sub['name'])) ?> and all its curriculum data?')">
        <input type="hidden" name="action" value="delete_subject">
        <input type="hidden" name="subject_id" value="<?= $sub['id'] ?>">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <button type="submit" class="btn btn-outline-danger btn-sm">
          <i class="fas fa-trash"></i>
        </button>
      </form>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Book Title</label>
          <input type="text" name="curriculum[<?= $sub['id'] ?>][book_title]"
                 class="form-control form-control-sm"
                 value="<?= h($curr['book_title'] ?? '') ?>"
                 placeholder="e.g. Mathematics Today">
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Author</label>
          <input type="text" name="curriculum[<?= $sub['id'] ?>][author]"
                 class="form-control form-control-sm"
                 value="<?= h($curr['author'] ?? '') ?>"
                 placeholder="Author name">
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Publisher</label>
          <input type="text" name="curriculum[<?= $sub['id'] ?>][publisher]"
                 class="form-control form-control-sm"
                 value="<?= h($curr['publisher'] ?? '') ?>"
                 placeholder="Publisher name">
        </div>
        <div class="col-md-2">
          <label class="form-label small fw-semibold">Edition</label>
          <input type="text" name="curriculum[<?= $sub['id'] ?>][edition]"
                 class="form-control form-control-sm"
                 value="<?= h($curr['edition'] ?? '') ?>"
                 placeholder="e.g. 2024">
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">
            Chapters / Topics
            <span class="text-muted fw-normal">(comma-separated or free text)</span>
          </label>
          <textarea name="curriculum[<?= $sub['id'] ?>][chapters]"
                    class="form-control form-control-sm" rows="2"
                    placeholder="e.g. Ch1: Number System, Ch2: Fractions, Ch3: Algebra..."><?= h($curr['chapters'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Notes / Additional Info</label>
          <textarea name="curriculum[<?= $sub['id'] ?>][notes]"
                    class="form-control form-control-sm" rows="2"
                    placeholder="Exam weightage, lab requirements, etc."><?= h($curr['notes'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <div class="d-flex justify-content-end gap-2 mb-4">
    <a href="curriculum.php?class_id=<?= $classId ?>&academic_year=<?= urlencode($acYear) ?>"
       class="btn btn-outline-secondary">Reset</a>
    <button type="submit" class="btn btn-success">
      <i class="fas fa-save me-1"></i>Save Curriculum
    </button>
  </div>
</form>

<?php endif; ?>

<!-- Class Overview -->
<div class="row g-3">
  <?php foreach ($classes as $cl): ?>
  <?php
  $subCount = $conn->query("SELECT COUNT(*) FROM subjects WHERE class_id={$cl['id']}")->fetch_row()[0];
  $currCount = $conn->query("SELECT COUNT(*) FROM curriculum WHERE class_id={$cl['id']} AND academic_year='{$conn->real_escape_string($acYear)}'")->fetch_row()[0];
  ?>
  <div class="col-md-3 col-sm-4 col-6">
    <a href="curriculum.php?class_id=<?= $cl['id'] ?>&academic_year=<?= urlencode($acYear) ?>"
       class="text-decoration-none">
      <div class="card border-0 shadow-sm <?= $cl['id']==$classId ? 'border-primary border-2' : '' ?>">
        <div class="card-body text-center p-3">
          <div class="fw-bold"><?= h($cl['name']) ?></div>
          <div class="small text-muted"><?= $subCount ?> subjects</div>
          <div class="small <?= $currCount>0 ? 'text-success' : 'text-secondary' ?>">
            <?= $currCount ?> filled
          </div>
        </div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<?php else: ?>
<!-- No class selected: show overview -->
<div class="row g-3">
  <?php foreach ($classes as $cl): ?>
  <?php
  $subCount  = $conn->query("SELECT COUNT(*) FROM subjects WHERE class_id={$cl['id']}")->fetch_row()[0];
  $currCount = $conn->query("SELECT COUNT(*) FROM curriculum WHERE class_id={$cl['id']} AND academic_year='{$conn->real_escape_string($acYear)}'")->fetch_row()[0];
  $coverage  = $subCount > 0 ? round($currCount/$subCount*100) : 0;
  ?>
  <div class="col-md-3 col-sm-4 col-6">
    <a href="curriculum.php?class_id=<?= $cl['id'] ?>&academic_year=<?= urlencode($acYear) ?>" class="text-decoration-none">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body text-center p-3">
          <div class="fs-4 fw-bold text-primary"><?= h($cl['name']) ?></div>
          <div class="small text-muted mb-2"><?= $subCount ?> subjects</div>
          <div class="progress mb-2" style="height:6px">
            <div class="progress-bar <?= $coverage==100?'bg-success':($coverage>0?'bg-primary':'bg-secondary') ?>"
                 style="width:<?= $coverage ?>%"></div>
          </div>
          <div class="small <?= $coverage==100?'text-success':($coverage>0?'text-primary':'text-muted') ?>">
            <?= $coverage ?>% filled
          </div>
        </div>
        <div class="card-footer bg-transparent text-center">
          <small class="text-primary">Manage →</small>
        </div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>


<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="action" value="add_subject">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Subject</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Subject Name <span class="text-danger">*</span></label>
            <input type="text" name="subject_name" class="form-control" required
                   placeholder="e.g. Mathematics, Science, Urdu">
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold">Subject Code <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" name="subject_code" class="form-control"
                   placeholder="e.g. MATH, SCI">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Add Subject</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
