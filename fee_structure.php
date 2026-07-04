<?php
$pageTitle = 'Fee Structure';
require_once 'includes/header.php';

// ── Handle actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add/Edit fee type
    if ($action === 'save_fee_type') {
        $ftid  = (int)($_POST['fee_type_id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $cat   = in_array($_POST['category']??'',['admission','monthly','other']) ? $_POST['category'] : 'monthly';
        $desc  = trim($_POST['description'] ?? '');
        $active= isset($_POST['is_active']) ? 1 : 0;
        if ($name) {
            if ($ftid) {
                $st = $conn->prepare("UPDATE fee_types SET name=?,category=?,description=?,is_active=? WHERE id=?");
                $st->bind_param('sssii',$name,$cat,$desc,$active,$ftid);
            } else {
                $st = $conn->prepare("INSERT INTO fee_types (name,category,description,is_active) VALUES (?,?,?,?)");
                $st->bind_param('sssi',$name,$cat,$desc,$active);
            }
            $st->execute();
            setFlash('success', 'Fee type saved.');
        }
        redirect('fee_structure.php#fee-types');
    }

    // Delete fee type
    if ($action === 'delete_fee_type') {
        $ftid = (int)($_POST['fee_type_id'] ?? 0);
        if ($ftid) $conn->query("DELETE FROM fee_types WHERE id=$ftid");
        setFlash('success', 'Fee type deleted.');
        redirect('fee_structure.php#fee-types');
    }

    // Save fee structure (amount per class per type)
    if ($action === 'save_structure') {
        $ay = getSetting('academic_year','2024-25');
        $amounts = $_POST['amounts'] ?? [];
        foreach ($amounts as $class_id => $types) {
            $cid = (int)$class_id;
            foreach ($types as $ft_id => $amount) {
                $fid = (int)$ft_id;
                $amt = (float)str_replace(',','',$amount);
                if ($amt <= 0) {
                    $conn->query("DELETE FROM fee_structures WHERE class_id=$cid AND fee_type_id=$fid AND academic_year='$ay'");
                    continue;
                }
                $ex = $conn->query("SELECT id FROM fee_structures WHERE class_id=$cid AND fee_type_id=$fid AND academic_year='$ay' LIMIT 1");
                if ($ex && $ex->num_rows > 0) {
                    $conn->query("UPDATE fee_structures SET amount=$amt WHERE class_id=$cid AND fee_type_id=$fid AND academic_year='$ay'");
                } else {
                    $conn->query("INSERT INTO fee_structures (class_id,fee_type_id,amount,academic_year) VALUES ($cid,$fid,$amt,'$ay')");
                }
            }
        }
        setFlash('success','Fee structure updated successfully.');
        redirect('fee_structure.php');
    }
}

// Fee type being edited
$editFeeType = [];
if (isset($_GET['edit_ft']) && is_numeric($_GET['edit_ft'])) {
    $r = $conn->query("SELECT * FROM fee_types WHERE id=".(int)$_GET['edit_ft']." LIMIT 1");
    if ($r) $editFeeType = $r->fetch_assoc() ?? [];
}

$feeTypes   = $conn->query("SELECT * FROM fee_types ORDER BY category, name");
$classes    = $conn->query("SELECT * FROM classes ORDER BY grade");
$monthlyFTs = $conn->query("SELECT * FROM fee_types WHERE category='monthly' AND is_active=1 ORDER BY name");
$ay = getSetting('academic_year','2024-25');

// Build structure matrix
$structure = [];
$sr = $conn->query("SELECT * FROM fee_structures WHERE academic_year='$ay'");
while($row=$sr->fetch_assoc()) {
    $structure[$row['class_id']][$row['fee_type_id']] = $row['amount'];
}
?>

<ul class="nav nav-tabs mb-4" id="feeStructureTabs">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-structure">
    <i class="fa-solid fa-table me-1"></i>Fee Structure by Class</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-types" id="fee-types-tab">
    <i class="fa-solid fa-tags me-1"></i>Fee Types</button></li>
</ul>

<div class="tab-content">

<!-- FEE STRUCTURE TAB -->
<div class="tab-pane fade show active" id="tab-structure">
  <div class="form-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-table me-2 text-primary"></i>Monthly Fee Structure — <?= h($ay) ?></h5>
      <small class="text-muted">Set to 0 to remove a fee from a class</small>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="save_structure">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <thead class="table-dark">
            <tr>
              <th>Class</th>
              <?php $monthlyFTs->data_seek(0); while($ft=$monthlyFTs->fetch_assoc()): ?>
              <th class="text-center"><?= h($ft['name']) ?></th>
              <?php endwhile; ?>
            </tr>
          </thead>
          <tbody>
          <?php $classes->data_seek(0); while($cls=$classes->fetch_assoc()): ?>
            <tr>
              <td class="fw-semibold"><?= h($cls['name']) ?></td>
              <?php $monthlyFTs->data_seek(0); while($ft=$monthlyFTs->fetch_assoc()): ?>
              <td>
                <input type="number" step="0.01" min="0"
                  name="amounts[<?= $cls['id'] ?>][<?= $ft['id'] ?>]"
                  class="form-control form-control-sm text-end"
                  value="<?= number_format($structure[$cls['id']][$ft['id']] ?? 0, 2, '.', '') ?>">
              </td>
              <?php endwhile; ?>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <button type="submit" class="btn btn-primary mt-2">
        <i class="fa-solid fa-floppy-disk me-2"></i>Save Fee Structure
      </button>
    </form>
  </div>
</div>

<!-- FEE TYPES TAB -->
<div class="tab-pane fade" id="tab-types">
  <div class="row g-4">
    <!-- Form -->
    <div class="col-md-4">
      <div class="form-card">
        <h6 class="fw-bold mb-3"><?= $editFeeType ? 'Edit Fee Type' : 'Add Fee Type' ?></h6>
        <form method="POST">
          <input type="hidden" name="action" value="save_fee_type">
          <input type="hidden" name="fee_type_id" value="<?= (int)($editFeeType['id']??0) ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= h($editFeeType['name']??'') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Category</label>
            <select name="category" class="form-select">
              <option value="monthly"   <?= ($editFeeType['category']??'')=='monthly'?'selected':'' ?>>Monthly</option>
              <option value="admission" <?= ($editFeeType['category']??'')=='admission'?'selected':'' ?>>Admission</option>
              <option value="other"     <?= ($editFeeType['category']??'')=='other'?'selected':'' ?>>Other</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Description</label>
            <textarea name="description" class="form-control" rows="2"><?= h($editFeeType['description']??'') ?></textarea>
          </div>
          <div class="mb-3 form-check">
            <input type="checkbox" name="is_active" id="is_active" class="form-check-input"
              <?= ($editFeeType['is_active']??1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Active</label>
          </div>
          <button type="submit" class="btn btn-primary w-100">
            <i class="fa-solid fa-floppy-disk me-2"></i><?= $editFeeType ? 'Update' : 'Add Fee Type' ?>
          </button>
          <?php if($editFeeType): ?>
          <a href="fee_structure.php#fee-types" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
          <?php endif; ?>
        </form>
      </div>
    </div>
    <!-- List -->
    <div class="col-md-8">
      <div class="table-card">
        <div class="card-header"><h6 class="mb-0 fw-semibold">All Fee Types</h6></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Category</th><th>Description</th><th>Active</th><th>Actions</th></tr></thead>
            <tbody>
            <?php $feeTypes->data_seek(0); while($ft=$feeTypes->fetch_assoc()): ?>
              <tr>
                <td class="fw-medium"><?= h($ft['name']) ?></td>
                <td><span class="badge bg-<?= $ft['category']==='admission'?'info':($ft['category']==='monthly'?'primary':'secondary') ?>">
                  <?= ucfirst($ft['category']) ?></span></td>
                <td class="text-muted small"><?= h(substr($ft['description']??'',0,60)) ?></td>
                <td><?= $ft['is_active'] ? '<span class="text-success">✓</span>' : '<span class="text-muted">✗</span>' ?></td>
                <td>
                  <a href="?edit_ft=<?= $ft['id'] ?>#fee-types" class="btn btn-sm btn-outline-warning">Edit</a>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete this fee type?')">
                    <input type="hidden" name="action" value="delete_fee_type">
                    <input type="hidden" name="fee_type_id" value="<?= $ft['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

</div><!-- tab-content -->
<script>
// Activate correct tab if hash in URL
document.addEventListener('DOMContentLoaded',function(){
  if(window.location.hash==='#fee-types'){
    document.getElementById('fee-types-tab').click();
  }
});
</script>

<?php require_once 'includes/footer.php'; ?>
