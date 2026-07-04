<?php
$pageTitle = 'Student Form';
require_once 'includes/header.php';

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;

// Fetch existing student if editing
$student = [];
if ($isEdit) {
    $r = $conn->query("SELECT * FROM students WHERE id=$id LIMIT 1");
    if (!$r || $r->num_rows === 0) { setFlash('error','Student not found.'); redirect('students.php'); }
    $student = $r->fetch_assoc();
    $pageTitle = 'Edit Student';
} else {
    $pageTitle = 'Add Student';
}

$classes = $conn->query("SELECT * FROM classes ORDER BY grade");
$errors  = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_POST;
    $name         = trim($f['name'] ?? '');
    $roll_no      = trim($f['roll_no'] ?? '');
    $father_name  = trim($f['father_name'] ?? '');
    $mother_name  = trim($f['mother_name'] ?? '');
    $dob          = $f['dob'] ?? '';
    $gender       = in_array($f['gender']??'',['male','female','other']) ? $f['gender'] : 'male';
    $class_id     = (int)($f['class_id'] ?? 0);
    $section      = trim($f['section'] ?? 'A');
    $admission_date = $f['admission_date'] ?? date('Y-m-d');
    $phone        = trim($f['phone'] ?? '');
    $email        = trim($f['email'] ?? '');
    $address      = trim($f['address'] ?? '');
    $status       = in_array($f['status']??'',['active','inactive','graduated','transferred']) ? $f['status'] : 'active';

    if (!$name)    $errors[] = 'Name is required.';
    if (!$roll_no) $errors[] = 'Roll number is required.';
    if (!$class_id) $errors[] = 'Class is required.';

    if (empty($errors)) {
        // Check duplicate roll_no
        $chk = $conn->prepare("SELECT id FROM students WHERE roll_no=? AND id!=?");
        $chk->bind_param('si', $roll_no, $id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $errors[] = "Roll number '$roll_no' already exists.";
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            $stmt = $conn->prepare(
                "UPDATE students SET roll_no=?,name=?,father_name=?,mother_name=?,dob=?,gender=?,
                 class_id=?,section=?,admission_date=?,phone=?,email=?,address=?,status=?
                 WHERE id=?"
            );
            $stmt->bind_param('ssssssissssss i',
                $roll_no,$name,$father_name,$mother_name,$dob,$gender,
                $class_id,$section,$admission_date,$phone,$email,$address,$status,$id
            );
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO students (roll_no,name,father_name,mother_name,dob,gender,
                 class_id,section,admission_date,phone,email,address,status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt->bind_param('ssssssissssss',
                $roll_no,$name,$father_name,$mother_name,$dob,$gender,
                $class_id,$section,$admission_date,$phone,$email,$address,$status
            );
        }
        if ($stmt->execute()) {
            $newId = $isEdit ? $id : $conn->insert_id;
            setFlash('success', $isEdit ? 'Student updated successfully.' : 'Student enrolled successfully.');
            redirect("student_view.php?id=$newId");
        } else {
            $errors[] = 'Database error: ' . $conn->error;
        }
    }
}

$v = $isEdit ? $student : ($_POST ?: []);
?>

<div style="max-width:900px">
  <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form method="POST" class="form-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h5 class="mb-0 fw-bold"><i class="fa-solid fa-user me-2 text-primary"></i><?= $pageTitle ?></h5>
      <a href="students.php" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
    </div>

    <div class="row g-3">
      <!-- Personal Info -->
      <div class="col-12"><h6 class="fw-semibold text-muted border-bottom pb-2">Personal Information</h6></div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" value="<?= h($v['name']??'') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Roll Number <span class="text-danger">*</span></label>
        <input type="text" name="roll_no" class="form-control" value="<?= h($v['roll_no']??'') ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Gender</label>
        <select name="gender" class="form-select">
          <option value="male"   <?= ($v['gender']??'')=='male'?'selected':'' ?>>Male</option>
          <option value="female" <?= ($v['gender']??'')=='female'?'selected':'' ?>>Female</option>
          <option value="other"  <?= ($v['gender']??'')=='other'?'selected':'' ?>>Other</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Father's Name</label>
        <input type="text" name="father_name" class="form-control" value="<?= h($v['father_name']??'') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Mother's Name</label>
        <input type="text" name="mother_name" class="form-control" value="<?= h($v['mother_name']??'') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Date of Birth</label>
        <input type="date" name="dob" class="form-control" value="<?= h($v['dob']??'') ?>">
      </div>

      <!-- Academic Info -->
      <div class="col-12 mt-2"><h6 class="fw-semibold text-muted border-bottom pb-2">Academic Information</h6></div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
        <select name="class_id" class="form-select" required>
          <option value="">— Select Class —</option>
          <?php $classes->data_seek(0); while($c=$classes->fetch_assoc()): ?>
          <option value="<?= $c['id'] ?>" <?= ($v['class_id']??0)==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Section</label>
        <input type="text" name="section" class="form-control" value="<?= h($v['section']??'A') ?>" maxlength="5">
      </div>
      <div class="col-md-5">
        <label class="form-label fw-semibold">Admission Date</label>
        <input type="date" name="admission_date" class="form-control" value="<?= h($v['admission_date']??date('Y-m-d')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Status</label>
        <select name="status" class="form-select">
          <option value="active"      <?= ($v['status']??'active')=='active'?'selected':'' ?>>Active</option>
          <option value="inactive"    <?= ($v['status']??'')=='inactive'?'selected':'' ?>>Inactive</option>
          <option value="graduated"   <?= ($v['status']??'')=='graduated'?'selected':'' ?>>Graduated</option>
          <option value="transferred" <?= ($v['status']??'')=='transferred'?'selected':'' ?>>Transferred</option>
        </select>
      </div>

      <!-- Contact Info -->
      <div class="col-12 mt-2"><h6 class="fw-semibold text-muted border-bottom pb-2">Contact Information</h6></div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Phone / WhatsApp</label>
        <input type="text" name="phone" class="form-control" value="<?= h($v['phone']??'') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Email</label>
        <input type="email" name="email" class="form-control" value="<?= h($v['email']??'') ?>">
      </div>
      <div class="col-md-12">
        <label class="form-label fw-semibold">Address</label>
        <textarea name="address" class="form-control" rows="2"><?= h($v['address']??'') ?></textarea>
      </div>

      <div class="col-12 mt-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary px-5">
          <i class="fa-solid fa-floppy-disk me-2"></i><?= $isEdit?'Update Student':'Enroll Student' ?>
        </button>
        <a href="<?= $isEdit?"student_view.php?id=$id":"students.php" ?>" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </form>
</div>

<?php require_once 'includes/footer.php'; ?>
