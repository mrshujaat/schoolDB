<?php
$pageTitle = 'Students';
require_once 'includes/header.php';

// Delete student
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $conn->query("DELETE FROM students WHERE id=$did");
    setFlash('success', 'Student removed successfully.');
    redirect('students.php');
}

// Filters
$filterClass  = isset($_GET['class_id']) && is_numeric($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$filterStatus = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$search       = isset($_GET['q']) ? $conn->real_escape_string(trim($_GET['q'])) : '';

$where = "WHERE 1=1";
if ($filterClass)  $where .= " AND s.class_id=$filterClass";
if ($filterStatus) $where .= " AND s.status='$filterStatus'";
if ($search)       $where .= " AND (s.name LIKE '%$search%' OR s.roll_no LIKE '%$search%' OR s.father_name LIKE '%$search%')";

$students = $conn->query(
    "SELECT s.*, c.name AS class_name
     FROM students s LEFT JOIN classes c ON c.id=s.class_id
     $where ORDER BY s.class_id, s.name"
);
$classes = $conn->query("SELECT * FROM classes ORDER BY grade");
?>

<!-- Filters -->
<div class="form-card mb-4 p-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Search</label>
      <input type="text" name="q" class="form-control" placeholder="Name, Roll No, Father Name…" value="<?= h($search) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Class</label>
      <select name="class_id" class="form-select">
        <option value="">All Classes</option>
        <?php $classes->data_seek(0); while($c=$classes->fetch_assoc()): ?>
        <option value="<?= $c['id'] ?>" <?= $filterClass==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Status</label>
      <select name="status" class="form-select">
        <option value="">All</option>
        <option value="active"      <?= $filterStatus=='active'?'selected':'' ?>>Active</option>
        <option value="inactive"    <?= $filterStatus=='inactive'?'selected':'' ?>>Inactive</option>
        <option value="graduated"   <?= $filterStatus=='graduated'?'selected':'' ?>>Graduated</option>
        <option value="transferred" <?= $filterStatus=='transferred'?'selected':'' ?>>Transferred</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-fill"><i class="fa-solid fa-magnifying-glass me-1"></i>Filter</button>
      <a href="students.php" class="btn btn-outline-secondary">Reset</a>
      <a href="student_form.php" class="btn btn-success"><i class="fa-solid fa-plus"></i></a>
    </div>
  </form>
</div>

<div class="table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-users me-2"></i>
      Student List <span class="badge bg-primary ms-1"><?= $students->num_rows ?></span>
    </h6>
    <a href="student_form.php" class="btn btn-success btn-sm">
      <i class="fa-solid fa-user-plus me-1"></i>Add Student
    </a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dt-table">
      <thead class="table-light">
        <tr>
          <th>Roll No</th>
          <th>Name</th>
          <th>Class / Section</th>
          <th>Father's Name</th>
          <th>Phone</th>
          <th>Outstanding</th>
          <th>Status</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($s = $students->fetch_assoc()):
        $due = studentOutstanding($s['id']);
        $statusColors = ['active'=>'success','inactive'=>'secondary','graduated'=>'info','transferred'=>'warning'];
        $sc = $statusColors[$s['status']] ?? 'secondary';
      ?>
        <tr>
          <td><code class="text-primary"><?= h($s['roll_no']) ?></code></td>
          <td>
            <div class="fw-semibold"><?= h($s['name']) ?></div>
            <?php if ($s['gender']=='female'): ?><small class="text-pink">♀</small><?php else: ?><small class="text-primary">♂</small><?php endif; ?>
          </td>
          <td><?= h($s['class_name'] ?? '—') ?> <span class="text-muted">/ <?= h($s['section']) ?></span></td>
          <td><?= h($s['father_name']) ?></td>
          <td><?= h($s['phone']) ?></td>
          <td>
            <?php if ($due > 0): ?>
              <span class="text-danger fw-semibold"><?= fmtMoney($due) ?></span>
            <?php else: ?>
              <span class="text-success"><i class="fa-solid fa-check-circle"></i> Clear</span>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-<?= $sc ?>"><?= ucfirst($s['status']) ?></span></td>
          <td class="text-center">
            <div class="btn-group btn-group-sm">
              <a href="student_view.php?id=<?= $s['id'] ?>" class="btn btn-outline-primary" title="View Profile"><i class="fa-solid fa-eye"></i></a>
              <a href="student_form.php?id=<?= $s['id'] ?>" class="btn btn-outline-warning" title="Edit"><i class="fa-solid fa-pencil"></i></a>
              <a href="payment.php?student_id=<?= $s['id'] ?>" class="btn btn-outline-success" title="Record Payment"><i class="fa-solid fa-dollar-sign"></i></a>
              <button onclick="confirmDelete('students.php?delete=<?= $s['id'] ?>','<?= h(addslashes($s['name'])) ?>')" class="btn btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
            </div>
          </td>
        </tr>
      <?php endwhile; ?>
      <?php if ($students->num_rows === 0): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No students found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
