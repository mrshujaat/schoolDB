<?php
require_once 'config.php';
require_once 'functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: receipts.php'); exit; }

$currency = getSetting('currency', 'SAR');
$schoolName    = getSetting('school_name', 'School');
$schoolTagline = getSetting('school_tagline', 'Excellence in Education');
$schoolAddress = getSetting('school_address', '');
$schoolPhone   = getSetting('school_phone', '');
$schoolEmail   = getSetting('school_email', '');

// Fetch receipt + student
$stmt = $conn->prepare("
    SELECT r.*, s.full_name, s.roll_no, s.father_name, s.phone, s.class_id,
           c.name AS class_name, s.section, s.admission_no
    FROM receipts r
    JOIN students s ON r.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE r.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$receipt = $stmt->get_result()->fetch_assoc();
if (!$receipt) { header('Location: receipts.php'); exit; }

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
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt <?= h($receipt['receipt_no']) ?> — <?= h($schoolName) ?></title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 13px;
    color: #1a1a2e;
    background: #f5f5f5;
  }
  .receipt-page {
    width: 210mm;
    min-height: 297mm;
    margin: 20px auto;
    background: #fff;
    padding: 30px 35px;
    box-shadow: 0 4px 20px rgba(0,0,0,.15);
  }

  /* Header / Letterhead */
  .letterhead {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 3px solid #1a2e4a;
    padding-bottom: 18px;
    margin-bottom: 20px;
  }
  .school-logo {
    width: 68px; height: 68px;
    background: linear-gradient(135deg,#1a2e4a,#3b82f6);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 26px; font-weight: 900;
    flex-shrink: 0;
  }
  .school-info { flex: 1; padding: 0 18px; }
  .school-name { font-size: 22px; font-weight: 800; color: #1a2e4a; }
  .school-tagline { font-size: 12px; color: #64748b; margin-top: 2px; }
  .school-contact { font-size: 11px; color: #64748b; margin-top: 5px; }
  .receipt-badge {
    text-align: right;
    flex-shrink: 0;
  }
  .receipt-badge .label {
    font-size: 11px; font-weight: 700; letter-spacing: .1em;
    text-transform: uppercase; color: #10b981;
  }
  .receipt-badge .receipt-no {
    font-size: 17px; font-weight: 800; color: #1a2e4a;
    font-family: 'Courier New', monospace;
    background: #f0fdf4; padding: 4px 10px;
    border: 1.5px solid #10b981; border-radius: 6px;
    display: inline-block; margin-top: 3px;
  }
  .receipt-badge .dt { font-size: 11px; color: #64748b; margin-top: 4px; }

  /* Title bar */
  .receipt-title {
    background: linear-gradient(135deg, #1a2e4a, #2563eb);
    color: #fff; text-align: center;
    padding: 10px; border-radius: 8px;
    font-size: 15px; font-weight: 700; letter-spacing: .05em;
    margin-bottom: 20px;
    text-transform: uppercase;
  }

  /* Student info box */
  .student-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 18px;
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 12px;
    margin-bottom: 20px;
  }
  .info-item .label { font-size: 10px; text-transform: uppercase; font-weight: 700; color: #64748b; }
  .info-item .value { font-size: 13px; font-weight: 600; color: #1a1a2e; margin-top: 2px; }

  /* Table */
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  thead th {
    background: #1a2e4a; color: #fff;
    padding: 9px 12px; font-size: 11px;
    text-transform: uppercase; letter-spacing: .06em;
    font-weight: 700;
  }
  thead th:last-child { text-align: right; }
  tbody td {
    padding: 9px 12px; border-bottom: 1px solid #f1f5f9;
    font-size: 12.5px;
  }
  tbody tr:nth-child(even) td { background: #fafafa; }
  .cf-badge {
    display: inline-block;
    background: #fef3c7; color: #92400e;
    font-size: 9px; font-weight: 700; padding: 1px 5px;
    border-radius: 3px; margin-left: 4px;
  }
  .amount-col { text-align: right; font-weight: 600; }
  tfoot td {
    padding: 10px 12px;
    font-weight: 700;
  }
  .total-row td { background: #f0fdf4 !important; border-top: 2px solid #10b981; }
  .total-label { text-align: right; font-size: 14px; color: #1a2e4a; }
  .total-amount { text-align: right; font-size: 16px; color: #10b981; }

  /* Payment meta strip */
  .pay-meta {
    display: flex; justify-content: space-between;
    background: #f0fdf4; border: 1px solid #bbf7d0;
    border-radius: 8px; padding: 14px 18px;
    margin-bottom: 22px;
  }
  .pay-meta-item { text-align: center; }
  .pay-meta-item .label { font-size: 10px; text-transform: uppercase; font-weight: 700; color: #065f46; }
  .pay-meta-item .value { font-size: 13px; font-weight: 700; color: #1a2e4a; margin-top: 3px; }

  /* Notes */
  .notes-box {
    background: #fffbeb; border: 1px solid #fde68a;
    border-radius: 6px; padding: 10px 14px;
    font-size: 12px; color: #78350f;
    margin-bottom: 20px;
  }

  /* Signature */
  .sig-row {
    display: flex; justify-content: space-between;
    margin-top: 30px; padding-top: 16px;
    border-top: 1px dashed #cbd5e1;
  }
  .sig-box { text-align: center; width: 160px; }
  .sig-line { border-top: 1.5px solid #1a2e4a; padding-top: 5px; font-size: 11px; color: #64748b; }

  /* Footer */
  .receipt-footer {
    text-align: center; margin-top: 20px;
    padding-top: 14px; border-top: 1px solid #e2e8f0;
    font-size: 10.5px; color: #94a3b8;
  }
  .watermark {
    font-size: 11px; font-weight: 700; color: #10b981;
    letter-spacing: .1em; text-transform: uppercase;
    border: 1px solid #10b981; display: inline-block;
    padding: 2px 10px; border-radius: 3px; margin-bottom: 4px;
  }

  /* Print / action bar (hides on print) */
  .action-bar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 999;
    background: #1a2e4a; color: #fff;
    display: flex; align-items: center; justify-content: space-between;
    padding: 10px 24px;
  }
  .action-bar .btn {
    padding: 6px 18px; border-radius: 6px; font-size: 13px;
    font-weight: 600; cursor: pointer; border: none; margin-left: 8px;
  }
  .btn-print { background: #10b981; color: #fff; }
  .btn-close-bar { background: rgba(255,255,255,.15); color: #fff; }

  @media print {
    body { background: #fff !important; }
    .action-bar { display: none !important; }
    .receipt-page { margin: 0; box-shadow: none; padding: 20px 25px; }
    @page { margin: 10mm; }
  }
</style>
</head>
<body>

<!-- Action Bar (hidden on print) -->
<div class="action-bar">
  <span style="font-weight:600;font-size:14px;">
    📄 Receipt <?= h($receipt['receipt_no']) ?> — <?= h($receipt['full_name']) ?>
  </span>
  <div>
    <button class="btn btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
    <button class="btn btn-close-bar" onclick="window.close()">✕ Close</button>
  </div>
</div>

<div style="height:52px;"></div><!-- spacer for action bar -->

<!-- Receipt Page -->
<div class="receipt-page">

  <!-- Letterhead -->
  <div class="letterhead">
    <div class="school-logo"><?= mb_substr($schoolName, 0, 1) ?></div>
    <div class="school-info">
      <div class="school-name"><?= h($schoolName) ?></div>
      <div class="school-tagline"><?= h($schoolTagline) ?></div>
      <div class="school-contact">
        <?php if ($schoolAddress) echo h($schoolAddress).' &nbsp;|&nbsp; '; ?>
        <?php if ($schoolPhone) echo 'Tel: '.h($schoolPhone).' &nbsp;|&nbsp; '; ?>
        <?php if ($schoolEmail) echo h($schoolEmail); ?>
      </div>
    </div>
    <div class="receipt-badge">
      <div class="label">Official Receipt</div>
      <div class="receipt-no"><?= h($receipt['receipt_no']) ?></div>
      <div class="dt"><?= date('d M Y, h:i A', strtotime($receipt['payment_date'])) ?></div>
    </div>
  </div>

  <!-- Title -->
  <div class="receipt-title">Fee Payment Receipt</div>

  <!-- Student Info -->
  <div class="student-box">
    <div class="info-item">
      <div class="label">Student Name</div>
      <div class="value"><?= h($receipt['full_name']) ?></div>
    </div>
    <div class="info-item">
      <div class="label">Roll Number</div>
      <div class="value"><?= h($receipt['roll_no']) ?></div>
    </div>
    <div class="info-item">
      <div class="label">Class / Section</div>
      <div class="value"><?= h($receipt['class_name']) ?><?= $receipt['section'] ? ' – '.h($receipt['section']) : '' ?></div>
    </div>
    <?php if ($receipt['admission_no']): ?>
    <div class="info-item">
      <div class="label">Admission No</div>
      <div class="value"><?= h($receipt['admission_no']) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($receipt['father_name']): ?>
    <div class="info-item">
      <div class="label">Father's Name</div>
      <div class="value"><?= h($receipt['father_name']) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($receipt['phone']): ?>
    <div class="info-item">
      <div class="label">Phone</div>
      <div class="value"><?= h($receipt['phone']) ?></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Items Table -->
  <table>
    <thead>
      <tr>
        <th style="width:35px">#</th>
        <th>Description</th>
        <th>Period</th>
        <th>Category</th>
        <th>Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $i => $item): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td>
          <?= h($item['fee_type_name'] ?? $item['description'] ?? '—') ?>
          <?php if ($item['is_carried_forward'] ?? false): ?>
          <span class="cf-badge" title="Carried forward from <?= monthName($item['carry_from_month']) ?> <?= $item['carry_from_year'] ?>">CF</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($item['period_month'] && $item['period_year']): ?>
            <?= monthName($item['period_month']) ?> <?= $item['period_year'] ?>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td><?= $item['category'] ? ucfirst($item['category']) : '—' ?></td>
        <td class="amount-col"><?= fmtMoney($item['amount'], $currency) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr class="total-row">
        <td colspan="4" class="total-label">TOTAL AMOUNT PAID</td>
        <td class="total-amount"><?= fmtMoney($receipt['total_amount'], $currency) ?></td>
      </tr>
    </tfoot>
  </table>

  <!-- Payment Meta -->
  <div class="pay-meta">
    <?php
    $labels = ['cash'=>'Cash','bank_transfer'=>'Bank Transfer','cheque'=>'Cheque','online'=>'Online'];
    $pm = $receipt['payment_method'];
    ?>
    <div class="pay-meta-item">
      <div class="label">Payment Method</div>
      <div class="value"><?= $labels[$pm] ?? ucfirst($pm) ?></div>
    </div>
    <div class="pay-meta-item">
      <div class="label">Payment Date</div>
      <div class="value"><?= date('d M Y', strtotime($receipt['payment_date'])) ?></div>
    </div>
    <div class="pay-meta-item">
      <div class="label">Time</div>
      <div class="value"><?= date('h:i A', strtotime($receipt['payment_date'])) ?></div>
    </div>
    <div class="pay-meta-item">
      <div class="label">Received By</div>
      <div class="value"><?= h($receipt['received_by']) ?></div>
    </div>
  </div>

  <?php if ($receipt['notes']): ?>
  <div class="notes-box"><strong>Note:</strong> <?= nl2br(h($receipt['notes'])) ?></div>
  <?php endif; ?>

  <!-- Signatures -->
  <div class="sig-row">
    <div class="sig-box">
      <div style="height:40px;"></div>
      <div class="sig-line">Cashier / Accountant</div>
    </div>
    <div class="sig-box">
      <div style="height:40px;"></div>
      <div class="sig-line">Parent / Guardian Signature</div>
    </div>
    <div class="sig-box">
      <div style="height:40px;"></div>
      <div class="sig-line">Principal</div>
    </div>
  </div>

  <!-- Footer -->
  <div class="receipt-footer">
    <div class="watermark">✓ PAID</div><br>
    This is a computer-generated receipt and is valid without a manual signature.<br>
    <?= h($schoolName) ?> — <?= h($schoolAddress) ?>
  </div>

</div>

<script>
// Auto-trigger print dialog if ?print=1
<?php if (isset($_GET['print'])): ?>
window.addEventListener('load', () => setTimeout(() => window.print(), 600));
<?php endif; ?>
</script>
</body>
</html>
