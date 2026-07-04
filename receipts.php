<?php
$pageTitle = 'All Receipts';
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';

$currency = getSetting('currency', 'SAR');

// Filters
$search    = trim($_GET['search'] ?? '');
$dateFrom  = $_GET['date_from'] ?? '';
$dateTo    = $_GET['date_to'] ?? '';
$method    = $_GET['method'] ?? '';
$classId   = intval($_GET['class_id'] ?? 0);

// Build WHERE
$where = ['1=1'];
$params = [];
$types  = '';

if ($search) {
    $where[] = '(r.receipt_no LIKE ? OR s.full_name LIKE ? OR s.roll_no LIKE ?)';
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= 'sss';
}
if ($dateFrom) {
    $where[] = 'DATE(r.payment_date) >= ?';
    $params[] = $dateFrom; $types .= 's';
}
if ($dateTo) {
    $where[] = 'DATE(r.payment_date) <= ?';
    $params[] = $dateTo; $types .= 's';
}
if ($method) {
    $where[] = 'r.payment_method = ?';
    $params[] = $method; $types .= 's';
}
if ($classId) {
    $where[] = 's.class_id = ?';
    $params[] = $classId; $types .= 'i';
}

$whereStr = implode(' AND ', $where);

// Total amount collected (filtered)
$sumSql = "SELECT COALESCE(SUM(r.total_amount),0) as total
           FROM receipts r JOIN students s ON r.student_id=s.id WHERE $whereStr";
$sumStmt = $conn->prepare($sumSql);
if ($types) $sumStmt->bind_param($types, ...$params);
$sumStmt->execute();
$totalCollected = $sumStmt->get_result()->fetch_assoc()['total'];

// Fetch receipts
$sql = "SELECT r.*, s.full_name, s.roll_no, c.name AS class_name
        FROM receipts r
        JOIN students s ON r.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE $whereStr
        ORDER BY r.payment_date DESC";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$receipts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Classes for filter
$classes = $conn->query("SELECT id, name FROM classes ORDER BY grade")->fetch_all(MYSQLI_ASSOC);

// Month totals by payment method
$methodSql = "SELECT payment_method, COUNT(*) as cnt, SUM(total_amount) as total
              FROM receipts r JOIN students s ON r.student_id=s.id
              WHERE $whereStr GROUP BY payment_method";
$mStmt = $conn->prepare($methodSql);
if ($types) $mStmt->bind_param($types, ...$params);
$mStmt->execute();
$methodStats = $mStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header d-flex align-items-center justify-content-between mb-4">
  <div>
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar me-2 text-success"></i>All Receipts</h4>
    <small class="text-muted">Complete payment history</small>
  </div>
  <a href="payment.php" class="btn btn-success">
    <i class="fas fa-plus me-1"></i>New Payment
  </a>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="fs-3 fw-bold text-success"><?= fmtMoney($totalCollected, $currency) ?></div>
        <small class="text-muted">Total Collected (Filtered)</small>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="fs-3 fw-bold text-primary"><?= count($receipts) ?></div>
        <small class="text-muted">Receipts Found</small>
      </div>
    </div>
  </div>
  <?php foreach ($methodStats as $ms): ?>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center">
        <div class="fs-5 fw-bold text-secondary"><?= fmtMoney($ms['total'], $currency) ?></div>
        <small class="text-muted"><?= ucwords(str_replace('_',' ',$ms['payment_method'])) ?> (<?= $ms['cnt'] ?>)</small>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Search</label>
        <input type="text" name="search" class="form-control form-control-sm"
               value="<?= h($search) ?>" placeholder="Receipt no / Student name / Roll no">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">From Date</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= h($dateFrom) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">To Date</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= h($dateTo) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Class</label>
        <select name="class_id" class="form-select form-select-sm">
          <option value="">All Classes</option>
          <?php foreach ($classes as $cl): ?>
          <option value="<?= $cl['id'] ?>" <?= $classId == $cl['id'] ? 'selected' : '' ?>><?= h($cl['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Method</label>
        <select name="method" class="form-select form-select-sm">
          <option value="">All Methods</option>
          <option value="cash" <?= $method=='cash'?'selected':'' ?>>Cash</option>
          <option value="bank_transfer" <?= $method=='bank_transfer'?'selected':'' ?>>Bank Transfer</option>
          <option value="cheque" <?= $method=='cheque'?'selected':'' ?>>Cheque</option>
          <option value="online" <?= $method=='online'?'selected':'' ?>>Online</option>
        </select>
      </div>
      <div class="col-md-1">
        <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
      </div>
    </form>
    <?php if ($search || $dateFrom || $dateTo || $method || $classId): ?>
    <div class="mt-2">
      <a href="receipts.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-times me-1"></i>Clear Filters
      </a>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Receipts Table -->
<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <table id="receiptsTable" class="table table-hover align-middle mb-0">
      <thead class="table-dark">
        <tr>
          <th>Receipt No</th>
          <th>Student</th>
          <th>Class</th>
          <th>Date & Time</th>
          <th>Amount</th>
          <th>Method</th>
          <th>Received By</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($receipts)): ?>
        <tr><td colspan="8" class="text-center py-5 text-muted">
          <i class="fas fa-file-invoice fa-2x mb-2 d-block"></i>No receipts found
        </td></tr>
        <?php else: foreach ($receipts as $r): ?>
        <tr>
          <td>
            <span class="badge bg-success-subtle text-success fw-semibold font-monospace">
              <?= h($r['receipt_no']) ?>
            </span>
          </td>
          <td>
            <a href="student_view.php?id=<?= $r['student_id'] ?>" class="text-decoration-none fw-semibold">
              <?= h($r['full_name']) ?>
            </a>
            <div class="small text-muted"><?= h($r['roll_no']) ?></div>
          </td>
          <td><?= h($r['class_name'] ?? '—') ?></td>
          <td>
            <div><?= date('d M Y', strtotime($r['payment_date'])) ?></div>
            <div class="small text-muted"><?= date('h:i A', strtotime($r['payment_date'])) ?></div>
          </td>
          <td class="fw-bold text-success"><?= fmtMoney($r['total_amount'], $currency) ?></td>
          <td>
            <?php
            $methLabels = ['cash'=>'Cash','bank_transfer'=>'Bank','cheque'=>'Cheque','online'=>'Online'];
            $methColors = ['cash'=>'success','bank_transfer'=>'primary','cheque'=>'warning','online'=>'info'];
            $m = $r['payment_method'];
            ?>
            <span class="badge bg-<?= $methColors[$m] ?? 'secondary' ?>-subtle text-<?= $methColors[$m] ?? 'secondary' ?>">
              <?= $methLabels[$m] ?? $m ?>
            </span>
          </td>
          <td class="small"><?= h($r['received_by']) ?></td>
          <td class="text-center">
            <a href="receipt_view.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="View">
              <i class="fas fa-eye"></i>
            </a>
            <a href="print_receipt.php?id=<?= $r['id'] ?>" target="_blank"
               class="btn btn-sm btn-outline-success" title="Print / PDF">
              <i class="fas fa-print"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
