<?php
$pageTitle = 'Fee Management';
require_once 'includes/header.php';

// Generate monthly fees action
if (isset($_GET['action']) && $_GET['action'] === 'generate') {
    $genMonth = (int)($_GET['month'] ?? date('n'));
    $genYear  = (int)($_GET['year']  ?? date('Y'));
    $students_all = $conn->query("SELECT id FROM students WHERE status='active'");
    $count = 0;
    while ($s = $students_all->fetch_assoc()) {
        generateMonthlyFees($s['id'], $genMonth, $genYear);
        $count++;
    }
    setFlash('success', "Generated fee records for $count active students for " . monthName($genMonth) . " $genYear.");
    redirect('fees.php');
}

// Mark paid
if (isset($_GET['mark_paid']) && is_numeric($_GET['mark_paid'])) {
    $fid = (int)$_GET['mark_paid'];
    $r   = $conn->query("SELECT * FROM student_fees WHERE id=$fid LIMIT 1");
    if ($r && $r->num_rows > 0) {
        $fee = $r->fetch_assoc();
        $conn->query("UPDATE student_fees SET paid_amount=amount, status='paid' WHERE id=$fid");
        setFlash('success', 'Fee marked as paid.');
    }
    redirect('fees.php?' . http_build_query(array_diff_key($_GET, ['mark_paid'=>0])));
}

// Filters
$filterClass  = isset($_GET['class_id'])  && is_numeric($_GET['class_id'])  ? (int)$_GET['class_id']  : 0;
$filterMonth  = isset($_GET['month'])     && is_numeric($_GET['month'])     ? (int)$_GET['month']     : (int)date('n');
$filterYear   = isset($_GET['year'])      && is_numeric($_GET['year'])      ? (int)$_GET['year']      : (int)date('Y');
$filterStatus = isset($_GET['status'])    ? $conn->real_escape_string($_GET['status']) : '';
$search       = isset($_GET['q'])         ? $conn->real_escape_string(trim($_GET['q'])) : '';

$where = "WHERE sf.month=$filterMonth AND sf.year=$filterYear";
if ($filterClass)  $where .= " AND s.class_id=$filterClass";
if ($filterStatus) $where .= " AND sf.status='$filterStatus'";
if ($search)       $where .= " AND (s.name LIKE '%$search%' OR s.roll_no LIKE '%$search%')";

$fees = $conn->query(
    "SELECT sf.*, s.name AS sname, s.roll_no, ft.name AS fee_name,
            c.name AS class_name, sf.id AS fee_id
     FROM student_fees sf
     JOIN students s ON s.id=sf.student_id
     JOIN fee_types ft ON ft.id=sf.fee_type_id
     LEFT JOIN classes c ON c.id=s.class_id
     $where
     ORDER BY sf.status, s.name, sf.month"
);

// Summary
$summary = $conn->query(
    "SELECT
       COUNT(*) AS total_records,
       COALESCE(SUM(amount),0) AS total_amount,
       COALESCE(SUM(paid_amount),0) AS total_paid,
       COALESCE(SUM(amount-paid_amount),0) AS total_due,
       SUM(status='paid') AS count_paid,
       SUM(status='partial') AS count_partial,
       SUM(status='unpaid') AS count_unpaid
     FROM student_fees sf JOIN students s ON s.id=sf.student_id
     WHERE sf.month=$filterMonth AND sf.year=$filterYear"
)->fetch_assoc();

$classes = $conn->query("SELECT * FROM classes ORDER BY grade");
$months = range(1,12);
$years  = range(date('Y')-2, date('Y')+1);
?>

<!-- Filters -->
<div class="form-card mb-4 p-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Month</label>
      <select name="month" class="form-select form-select-sm">
        <?php foreach($months as $m): ?>
        <option value="<?= $m ?>" <?= $filterMonth==$m?'selected':'' ?>><?= monthName($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Year</label>
      <select name="year" class="form-select form-select-sm">
        <?php foreach($years as $y): ?>
        <option value="<?= $y ?>" <?= $filterYear==$y?'selected':'' ?>><?= $y ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Class</label>
      <select name="class_id" class="form-select form-select-sm">
        <option value="">All Classes</option>
        <?php $classes->data_seek(0); while($c=$classes->fetch_assoc()): ?>
        <option value="<?= $c['id'] ?>" <?= $filterClass==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">All Status</option>
        <option value="unpaid"  <?= $filterStatus=='unpaid'?'selected':'' ?>>Unpaid</option>
        <option value="partial" <?= $filterStatus=='partial'?'selected':'' ?>>Partial</option>
        <option value="paid"    <?= $filterStatus=='paid'?'selected':'' ?>>Paid</option>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Search</label>
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Name or Roll #" value="<?= h($search) ?>">
    </div>
    <div class="col-md-1 d-grid">
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </div>
  </form>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <div class="card border-0 rounded-3 shadow-sm" style="background:#dbeafe">
      <div class="card-body p-3">
        <div class="fw-bold text-primary fs-4"><?= fmtMoney($summary['total_amount']) ?></div>
        <div class="text-muted small">Total Fee for Period</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 rounded-3 shadow-sm" style="background:#dcfce7">
      <div class="card-body p-3">
        <div class="fw-bold text-success fs-4"><?= fmtMoney($summary['total_paid']) ?></div>
        <div class="text-muted small">Collected (<?= $summary['count_paid'] ?> fully paid)</div>
      </div>
    </div>
  </div>
  <div class="col-sm-4">
    <div class="card border-0 rounded-3 shadow-sm" style="background:#fee2e2">
      <div class="card-body p-3">
        <div class="fw-bold text-danger fs-4"><?= fmtMoney($summary['total_due']) ?></div>
        <div class="text-muted small">Outstanding (<?= $summary['count_unpaid'] + $summary['count_partial'] ?> records)</div>
      </div>
    </div>
  </div>
</div>

<!-- Actions -->
<div class="d-flex gap-2 mb-3 flex-wrap">
  <a href="fees.php?action=generate&month=<?= $filterMonth ?>&year=<?= $filterYear ?>"
     class="btn btn-success btn-sm"
     onclick="return confirm('Generate fee records for all active students for <?= monthName($filterMonth).' '.$filterYear ?>?')">
    <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Generate Fees for <?= monthName($filterMonth) ?> <?= $filterYear ?>
  </a>
  <a href="payment.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus me-1"></i>Record Payment</a>
  <a href="fee_structure.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-sliders me-1"></i>Fee Structure</a>
</div>

<!-- Fee Table -->
<div class="table-card">
  <div class="card-header">
    <h6 class="mb-0 fw-semibold">
      <i class="fa-solid fa-money-bill-wave me-2"></i>
      Fee Records — <?= monthName($filterMonth) ?> <?= $filterYear ?>
      <span class="badge bg-secondary ms-2"><?= $fees->num_rows ?></span>
    </h6>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 dt-table">
      <thead class="table-light"><tr>
        <th>Student</th><th>Class</th><th>Fee Type</th><th>Amount</th><th>Paid</th><th>Due</th><th>Due Date</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php while($f=$fees->fetch_assoc()):
        $remaining = $f['amount'] - $f['paid_amount'];
        $overdue   = $f['status'] !== 'paid' && strtotime($f['due_date']??'') < time();
      ?>
        <tr class="<?= $overdue?'table-danger-light':'' ?>">
          <td>
            <a href="student_view.php?id=<?= $f['student_id'] ?>" class="text-decoration-none fw-medium">
              <?= h($f['sname']) ?>
            </a>
            <small class="text-muted d-block"><?= h($f['roll_no']) ?></small>
          </td>
          <td><?= h($f['class_name']??'—') ?></td>
          <td><?= h($f['fee_name']) ?>
            <?php if($f['is_carried_forward']): ?>
              <span class="badge bg-warning text-dark" title="Carried forward">CF</span>
            <?php endif; ?>
          </td>
          <td><?= fmtMoney($f['amount']) ?></td>
          <td class="text-success"><?= fmtMoney($f['paid_amount']) ?></td>
          <td class="<?= $remaining>0?'text-danger fw-semibold':'' ?>"><?= fmtMoney($remaining) ?></td>
          <td class="<?= $overdue?'text-danger':'' ?>"><?= $f['due_date']?date('d M Y',strtotime($f['due_date'])):'—' ?></td>
          <td><span class="badge badge-status-<?= $f['status'] ?>"><?= ucfirst($f['status']) ?></span></td>
          <td>
            <?php if($f['status']!=='paid'): ?>
              <a href="payment.php?student_id=<?= $f['student_id'] ?>" class="btn btn-xs btn-sm btn-success">Pay</a>
              <a href="fees.php?mark_paid=<?= $f['fee_id'] ?>&month=<?= $filterMonth ?>&year=<?= $filterYear ?>"
                 onclick="return confirm('Mark this fee as fully paid?')"
                 class="btn btn-xs btn-sm btn-outline-success">Quick</a>
            <?php else: ?>
              <span class="text-success small"><i class="fa-solid fa-check-circle"></i></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      <?php if($fees->num_rows===0): ?><tr><td colspan="9" class="text-center text-muted py-4">No fee records for this period. Click "Generate Fees" to create them.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
