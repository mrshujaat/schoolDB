<?php
$pageTitle = 'View Receipt';
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/header.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { redirect('receipts.php'); }

$currency = getSetting('currency', 'SAR');

// Fetch receipt + student
$stmt = $conn->prepare("
    SELECT r.*, s.full_name, s.roll_no, s.father_name, s.phone, s.class_id,
           c.name AS class_name, c.grade,
           s.section, s.admission_no
    FROM receipts r
    JOIN students s ON r.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE r.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$receipt = $stmt->get_result()->fetch_assoc();
if (!$receipt) { redirect('receipts.php'); }

// Fetch line items
$itemStmt = $conn->prepare("
    SELECT ri.*, ft.name AS fee_type_name, ft.category,
           sf.is_carried_forward, sf.carry_from_month, sf.carry_from_year
    FROM receipt_items ri
    LEFT JOIN student_fees sf ON ri.student_fee_id = sf.id
    LEFT JOIN fee_types ft ON sf.fee_type_id = ft.id
    WHERE ri.receipt_id = ?
    ORDER BY ri.period_year, ri.period_month, ri.id
");
$itemStmt->bind_param('i', $id);
$itemStmt->execute();
$items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="receipts.php">Receipts</a></li>
    <li class="breadcrumb-item active"><?= h($receipt['receipt_no']) ?></li>
  </ol>
</nav>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h4 class="mb-0"><i class="fas fa-receipt me-2 text-success"></i>Receipt Details</h4>
  <div class="d-flex gap-2">
    <a href="print_receipt.php?id=<?= $id ?>" target="_blank" class="btn btn-success">
      <i class="fas fa-print me-1"></i>Print / Download PDF
    </a>
    <a href="receipts.php" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-1"></i>Back
    </a>
  </div>
</div>

<div class="row g-4">
  <!-- Receipt Card -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
        <div>
          <h5 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Payment Receipt</h5>
          <small class="opacity-75">Official Receipt of Payment</small>
        </div>
        <div class="text-end">
          <div class="fs-5 fw-bold font-monospace"><?= h($receipt['receipt_no']) ?></div>
          <small class="opacity-75"><?= date('d M Y, h:i A', strtotime($receipt['payment_date'])) ?></small>
        </div>
      </div>
      <div class="card-body p-4">

        <!-- Student Info Row -->
        <div class="row g-3 mb-4 p-3 bg-light rounded">
          <div class="col-sm-6">
            <div class="small text-muted fw-semibold text-uppercase tracking-wide">Student Name</div>
            <div class="fw-bold fs-5"><?= h($receipt['full_name']) ?></div>
          </div>
          <div class="col-sm-3">
            <div class="small text-muted fw-semibold text-uppercase">Roll No</div>
            <div class="fw-semibold"><?= h($receipt['roll_no']) ?></div>
          </div>
          <div class="col-sm-3">
            <div class="small text-muted fw-semibold text-uppercase">Class</div>
            <div class="fw-semibold"><?= h($receipt['class_name']) ?> <?= $receipt['section'] ? '- '.h($receipt['section']) : '' ?></div>
          </div>
          <?php if ($receipt['admission_no']): ?>
          <div class="col-sm-4">
            <div class="small text-muted fw-semibold text-uppercase">Admission No</div>
            <div><?= h($receipt['admission_no']) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($receipt['father_name']): ?>
          <div class="col-sm-4">
            <div class="small text-muted fw-semibold text-uppercase">Father's Name</div>
            <div><?= h($receipt['father_name']) ?></div>
          </div>
          <?php endif; ?>
          <?php if ($receipt['phone']): ?>
          <div class="col-sm-4">
            <div class="small text-muted fw-semibold text-uppercase">Phone</div>
            <div><?= h($receipt['phone']) ?></div>
          </div>
          <?php endif; ?>
        </div>

        <!-- Fee Line Items -->
        <h6 class="fw-bold text-secondary mb-3 border-bottom pb-2">
          <i class="fas fa-list me-2"></i>Payment Breakdown
        </h6>
        <table class="table table-sm">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Description</th>
              <th>Period</th>
              <th>Note</th>
              <th class="text-end">Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
              <td class="text-muted"><?= $i+1 ?></td>
              <td>
                <strong><?= h($item['fee_type_name'] ?? $item['description'] ?? '—') ?></strong>
                <?php if ($item['category']): ?>
                <span class="badge bg-secondary-subtle text-secondary ms-1 small">
                  <?= ucfirst($item['category']) ?>
                </span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($item['period_month'] && $item['period_year']): ?>
                  <span class="text-muted"><?= monthName($item['period_month']) ?> <?= $item['period_year'] ?></span>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($item['is_carried_forward'] ?? false): ?>
                  <span class="badge bg-warning text-dark" title="Carried forward from <?= monthName($item['carry_from_month']) ?> <?= $item['carry_from_year'] ?>">
                    <i class="fas fa-arrow-right me-1"></i>CF
                  </span>
                <?php endif; ?>
              </td>
              <td class="text-end fw-semibold"><?= fmtMoney($item['amount'], $currency) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="table-success">
              <td colspan="4" class="text-end fw-bold fs-5">Total Paid</td>
              <td class="text-end fw-bold fs-5 text-success"><?= fmtMoney($receipt['total_amount'], $currency) ?></td>
            </tr>
          </tfoot>
        </table>

        <!-- Payment Meta -->
        <div class="row g-3 mt-1 p-3 bg-success bg-opacity-10 rounded border border-success border-opacity-25">
          <div class="col-sm-4 text-center">
            <div class="small text-muted fw-semibold text-uppercase">Payment Method</div>
            <div class="fw-bold text-success">
              <?php
              $icons = ['cash'=>'fa-money-bill-wave','bank_transfer'=>'fa-university','cheque'=>'fa-money-check','online'=>'fa-globe'];
              $labels = ['cash'=>'Cash','bank_transfer'=>'Bank Transfer','cheque'=>'Cheque','online'=>'Online'];
              $pm = $receipt['payment_method'];
              ?>
              <i class="fas <?= $icons[$pm] ?? 'fa-credit-card' ?> me-1"></i>
              <?= $labels[$pm] ?? ucfirst($pm) ?>
            </div>
          </div>
          <div class="col-sm-4 text-center">
            <div class="small text-muted fw-semibold text-uppercase">Payment Date</div>
            <div class="fw-bold"><?= date('d M Y', strtotime($receipt['payment_date'])) ?></div>
            <div class="small text-muted"><?= date('h:i A', strtotime($receipt['payment_date'])) ?></div>
          </div>
          <div class="col-sm-4 text-center">
            <div class="small text-muted fw-semibold text-uppercase">Received By</div>
            <div class="fw-bold"><?= h($receipt['received_by']) ?></div>
          </div>
        </div>

        <?php if ($receipt['notes']): ?>
        <div class="mt-3 p-3 bg-light rounded">
          <strong class="small text-muted">Notes:</strong>
          <div class="small mt-1"><?= nl2br(h($receipt['notes'])) ?></div>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>

  <!-- Side panel -->
  <div class="col-lg-4">

    <!-- Quick Stats -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header fw-semibold"><i class="fas fa-info-circle me-2 text-primary"></i>Receipt Info</div>
      <div class="card-body">
        <dl class="row mb-0 small">
          <dt class="col-5 text-muted">Receipt No</dt>
          <dd class="col-7 font-monospace fw-semibold text-success"><?= h($receipt['receipt_no']) ?></dd>
          <dt class="col-5 text-muted">Issued On</dt>
          <dd class="col-7"><?= date('d M Y', strtotime($receipt['created_at'])) ?></dd>
          <dt class="col-5 text-muted">Items</dt>
          <dd class="col-7"><?= count($items) ?></dd>
          <dt class="col-5 text-muted">Total</dt>
          <dd class="col-7 fw-bold text-success fs-6"><?= fmtMoney($receipt['total_amount'], $currency) ?></dd>
        </dl>
      </div>
    </div>

    <!-- Student Quick Info -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header fw-semibold"><i class="fas fa-user-graduate me-2 text-primary"></i>Student</div>
      <div class="card-body">
        <p class="fw-bold mb-1"><?= h($receipt['full_name']) ?></p>
        <p class="small text-muted mb-2"><?= h($receipt['class_name']) ?></p>
        <a href="student_view.php?id=<?= $receipt['student_id'] ?>" class="btn btn-outline-primary btn-sm w-100">
          <i class="fas fa-eye me-1"></i>View Student Profile
        </a>
        <a href="fees.php?student=<?= $receipt['student_id'] ?>" class="btn btn-outline-secondary btn-sm w-100 mt-2">
          <i class="fas fa-file-invoice-dollar me-1"></i>Fee History
        </a>
      </div>
    </div>

    <!-- Actions -->
    <div class="card border-0 shadow-sm">
      <div class="card-header fw-semibold"><i class="fas fa-bolt me-2 text-warning"></i>Actions</div>
      <div class="card-body d-grid gap-2">
        <a href="print_receipt.php?id=<?= $id ?>" target="_blank" class="btn btn-success">
          <i class="fas fa-print me-2"></i>Print / Save as PDF
        </a>
        <a href="payment.php?student_id=<?= $receipt['student_id'] ?>" class="btn btn-outline-primary">
          <i class="fas fa-plus me-2"></i>New Payment
        </a>
        <a href="receipts.php" class="btn btn-outline-secondary">
          <i class="fas fa-list me-2"></i>All Receipts
        </a>
      </div>
    </div>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
