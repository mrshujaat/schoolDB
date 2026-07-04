<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

// ── Stats ───────────────────────────────────────────────
$totalStudents  = $conn->query("SELECT COUNT(*) c FROM students WHERE status='active'")->fetch_assoc()['c'];
$totalCollected = $conn->query("SELECT COALESCE(SUM(total_amount),0) c FROM receipts WHERE MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetch_assoc()['c'];
$totalOutstanding = $conn->query("SELECT COALESCE(SUM(amount-paid_amount),0) c FROM student_fees WHERE status!='paid'")->fetch_assoc()['c'];
$totalNotifications = $conn->query("SELECT COUNT(*) c FROM notifications WHERE is_published=1")->fetch_assoc()['c'];

// ── Class-wise student count ─────────────────────────────
$classStats = $conn->query(
    "SELECT c.name, COUNT(s.id) AS cnt
     FROM classes c LEFT JOIN students s ON s.class_id=c.id AND s.status='active'
     GROUP BY c.id ORDER BY c.grade"
);

// ── Recent receipts ──────────────────────────────────────
$recentReceipts = $conn->query(
    "SELECT r.receipt_no, r.total_amount, r.payment_date, r.payment_method,
            s.name AS sname, s.roll_no
     FROM receipts r JOIN students s ON s.id=r.student_id
     ORDER BY r.created_at DESC LIMIT 8"
);

// ── Recent notifications ─────────────────────────────────
$recentNotifs = $conn->query(
    "SELECT n.*, c.name AS class_name
     FROM notifications n LEFT JOIN classes c ON c.id=n.target_class
     WHERE n.is_published=1 ORDER BY n.created_at DESC LIMIT 5"
);

// ── Outstanding by class ─────────────────────────────────
$outstandingClass = $conn->query(
    "SELECT c.name, COALESCE(SUM(sf.amount-sf.paid_amount),0) AS due
     FROM classes c JOIN students s ON s.class_id=c.id
     JOIN student_fees sf ON sf.student_id=s.id AND sf.status!='paid'
     GROUP BY c.id ORDER BY due DESC LIMIT 5"
);
?>

<!-- Stat Cards -->
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-sm-6">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="icon-box" style="background:#dbeafe"><i class="fa-solid fa-users text-primary"></i></div>
        <div>
          <div class="fw-bold fs-3 lh-1"><?= $totalStudents ?></div>
          <div class="text-muted small">Active Students</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-sm-6">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="icon-box" style="background:#dcfce7"><i class="fa-solid fa-money-bill-wave text-success"></i></div>
        <div>
          <div class="fw-bold fs-3 lh-1"><?= fmtMoney($totalCollected) ?></div>
          <div class="text-muted small">Collected This Month</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-sm-6">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="icon-box" style="background:#fee2e2"><i class="fa-solid fa-circle-exclamation text-danger"></i></div>
        <div>
          <div class="fw-bold fs-3 lh-1"><?= fmtMoney($totalOutstanding) ?></div>
          <div class="text-muted small">Total Outstanding</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-sm-6">
    <div class="card stat-card h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="icon-box" style="background:#fef3c7"><i class="fa-solid fa-bell text-warning"></i></div>
        <div>
          <div class="fw-bold fs-3 lh-1"><?= $totalNotifications ?></div>
          <div class="text-muted small">Published Notices</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Class-wise student chart -->
  <div class="col-lg-5">
    <div class="table-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-chart-bar me-2 text-primary"></i>Students by Class</h6>
        <a href="students.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
      <div class="card-body p-3">
        <canvas id="classChart" height="260"></canvas>
      </div>
    </div>
  </div>

  <!-- Outstanding fees by class -->
  <div class="col-lg-4">
    <div class="table-card h-100">
      <div class="card-header">
        <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i>Top Outstanding Fees</h6>
      </div>
      <ul class="list-group list-group-flush">
        <?php while ($row = $outstandingClass->fetch_assoc()): ?>
        <li class="list-group-item d-flex justify-content-between align-items-center px-4">
          <span><?= h($row['name']) ?></span>
          <span class="badge bg-danger rounded-pill"><?= fmtMoney($row['due']) ?></span>
        </li>
        <?php endwhile; ?>
        <?php if ($outstandingClass->num_rows === 0): ?>
        <li class="list-group-item text-center text-success py-4">
          <i class="fa-solid fa-circle-check fa-2x mb-2 d-block"></i>All fees are up to date!
        </li>
        <?php endif; ?>
      </ul>
      <div class="card-footer text-center">
        <a href="fees.php" class="btn btn-sm btn-danger">Manage Fees</a>
      </div>
    </div>
  </div>

  <!-- Quick actions -->
  <div class="col-lg-3">
    <div class="table-card h-100">
      <div class="card-header">
        <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-bolt me-2 text-warning"></i>Quick Actions</h6>
      </div>
      <div class="card-body d-grid gap-2 p-3">
        <a href="student_form.php" class="btn btn-primary"><i class="fa-solid fa-user-plus me-2"></i>Enroll Student</a>
        <a href="fees.php?action=generate" class="btn btn-success"><i class="fa-solid fa-file-invoice me-2"></i>Generate Monthly Fees</a>
        <a href="payment.php" class="btn btn-info text-white"><i class="fa-solid fa-hand-holding-dollar me-2"></i>Record Payment</a>
        <a href="phase_tests.php" class="btn btn-warning text-dark"><i class="fa-solid fa-flask me-2"></i>Add Phase Test</a>
        <a href="notifications.php?action=new" class="btn btn-secondary"><i class="fa-solid fa-bullhorn me-2"></i>Issue Notice</a>
      </div>
    </div>
  </div>

  <!-- Recent payments -->
  <div class="col-lg-8">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-receipt me-2 text-success"></i>Recent Payments</h6>
        <a href="receipts.php" class="btn btn-sm btn-outline-success">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
          <thead class="table-light"><tr>
            <th>Receipt #</th><th>Student</th><th>Amount</th><th>Method</th><th>Date</th><th></th>
          </tr></thead>
          <tbody>
          <?php while ($row = $recentReceipts->fetch_assoc()): ?>
          <tr>
            <td><code><?= h($row['receipt_no']) ?></code></td>
            <td><div class="fw-medium"><?= h($row['sname']) ?></div><small class="text-muted"><?= h($row['roll_no']) ?></small></td>
            <td class="fw-semibold text-success"><?= fmtMoney($row['total_amount']) ?></td>
            <td><span class="badge bg-light text-dark"><?= ucfirst(str_replace('_',' ',$row['payment_method'])) ?></span></td>
            <td class="text-muted small"><?= date('d M Y, H:i', strtotime($row['payment_date'])) ?></td>
            <td><a href="receipt_view.php?id=<?= urlencode($row['receipt_no']) ?>" class="btn btn-xs btn-sm btn-outline-secondary">View</a></td>
          </tr>
          <?php endwhile; ?>
          <?php if ($recentReceipts->num_rows === 0): ?><tr><td colspan="6" class="text-center text-muted py-3">No payments recorded yet</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent notifications -->
  <div class="col-lg-4">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-bell me-2 text-primary"></i>Latest Notices</h6>
        <a href="notifications.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
      <div class="card-body p-0">
        <?php while ($n = $recentNotifs->fetch_assoc()):
          $typeColors = ['holiday'=>'indigo','exam'=>'warning','fee'=>'success','event'=>'primary','urgent'=>'danger','general'=>'secondary'];
          $tc = $typeColors[$n['type']] ?? 'secondary';
        ?>
        <div class="p-3 border-bottom notif-<?= $n['type'] ?>">
          <div class="d-flex justify-content-between">
            <span class="badge bg-<?= $tc ?> bg-opacity-15 text-<?= $tc ?> text-capitalize"><?= $n['type'] ?></span>
            <small class="text-muted"><?= date('d M', strtotime($n['created_at'])) ?></small>
          </div>
          <div class="fw-medium mt-1 small"><?= h($n['title']) ?></div>
          <?php if ($n['target_class']): ?><small class="text-muted">📚 <?= h($n['class_name']) ?></small><?php endif; ?>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function(){
  const labels=[]; const data=[];
  <?php $classStats->data_seek(0); while($row=$classStats->fetch_assoc()): ?>
  labels.push(<?= json_encode($row['name']) ?>);
  data.push(<?= (int)$row['cnt'] ?>);
  <?php endwhile; ?>
  new Chart(document.getElementById('classChart'),{
    type:'bar',
    data:{labels,datasets:[{label:'Students',data,
      backgroundColor:'rgba(59,130,246,.7)',borderRadius:6}]},
    options:{responsive:true,plugins:{legend:{display:false}},
             scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}
  });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
