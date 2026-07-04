<?php
$pageTitle = 'Record Payment';
require_once 'includes/header.php';

$student_id = isset($_GET['student_id']) && is_numeric($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Process payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid       = (int)($_POST['student_id'] ?? 0);
    $payDate   = $_POST['payment_date'] ?? date('Y-m-d H:i:s');
    $method    = $_POST['payment_method'] ?? 'cash';
    $receivedBy= trim($_POST['received_by'] ?? 'Cashier');
    $notes     = trim($_POST['notes'] ?? '');
    $feeIds    = $_POST['fee_ids'] ?? [];
    $amounts   = $_POST['pay_amounts'] ?? [];

    if (!$sid || empty($feeIds)) {
        setFlash('error', 'Please select a student and at least one fee to pay.');
        redirect("payment.php?student_id=$sid");
    }

    $totalPaid = 0;
    $receiptNo = generateReceiptNo();

    // Insert receipt
    $rs = $conn->prepare(
        "INSERT INTO receipts (receipt_no,student_id,payment_date,total_amount,payment_method,received_by,notes)
         VALUES (?,?,?,0,?,?,?)"
    );
    $rs->bind_param('sisdss', $receiptNo, $sid, $payDate, $method, $receivedBy, $notes);
    $rs->execute();
    $receipt_id = $conn->insert_id;

    // Process each fee item
    foreach ($feeIds as $i => $fid) {
        $fid = (int)$fid;
        $payAmt = (float)($amounts[$i] ?? 0);
        if ($payAmt <= 0) continue;

        // Get fee record
        $fr = $conn->query("SELECT * FROM student_fees WHERE id=$fid LIMIT 1");
        if (!$fr || $fr->num_rows === 0) continue;
        $feeRow = $fr->fetch_assoc();

        $newPaid = min($feeRow['paid_amount'] + $payAmt, $feeRow['amount']);
        $newStatus = $newPaid >= $feeRow['amount'] ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

        $conn->query("UPDATE student_fees SET paid_amount=$newPaid, status='$newStatus' WHERE id=$fid");

        // Receipt item
        $ftname = $conn->query("SELECT ft.name FROM fee_types ft JOIN student_fees sf ON sf.fee_type_id=ft.id WHERE sf.id=$fid LIMIT 1")->fetch_assoc()['name'] ?? '';
        $desc = "$ftname — " . monthName($feeRow['month']) . ' ' . $feeRow['year'];
        if ($feeRow['is_carried_forward']) $desc .= ' (CF)';

        $ri = $conn->prepare("INSERT INTO receipt_items (receipt_id,student_fee_id,description,period_month,period_year,amount) VALUES (?,?,?,?,?,?)");
        $ri->bind_param('iisiid', $receipt_id, $fid, $desc, $feeRow['month'], $feeRow['year'], $payAmt);
        $ri->execute();
        $totalPaid += $payAmt;
    }

    // Update receipt total
    $conn->query("UPDATE receipts SET total_amount=$totalPaid WHERE id=$receipt_id");

    setFlash('success', "Payment of " . fmtMoney($totalPaid) . " recorded. Receipt: $receiptNo");
    redirect("receipt_view.php?id=" . urlencode($receiptNo));
}

// Get students list
$studentsAll = $conn->query("SELECT s.id, s.name, s.roll_no, c.name AS class_name FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.status='active' ORDER BY s.name");

$selectedStudent = null;
$outstandingFees = [];
if ($student_id) {
    $sr = $conn->query("SELECT s.*, c.name AS class_name FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=$student_id LIMIT 1");
    if ($sr) $selectedStudent = $sr->fetch_assoc();

    $feeQ = $conn->query(
        "SELECT sf.*, ft.name AS fee_name
         FROM student_fees sf JOIN fee_types ft ON ft.id=sf.fee_type_id
         WHERE sf.student_id=$student_id AND sf.status!='paid'
         ORDER BY sf.year ASC, sf.month ASC"
    );
    while($f=$feeQ->fetch_assoc()) $outstandingFees[] = $f;
}
?>

<div style="max-width:900px">
<div class="form-card">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="fa-solid fa-hand-holding-dollar me-2 text-success"></i>Record Payment</h5>
    <a href="fees.php" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
  </div>

  <!-- Student selector -->
  <div class="mb-4">
    <label class="form-label fw-semibold">Select Student</label>
    <select id="studentSelect" class="form-select" onchange="window.location='payment.php?student_id='+this.value">
      <option value="">— Choose a student —</option>
      <?php while($s=$studentsAll->fetch_assoc()): ?>
      <option value="<?= $s['id'] ?>" <?= $s['id']==$student_id?'selected':'' ?>>
        <?= h($s['roll_no']) ?> — <?= h($s['name']) ?> (<?= h($s['class_name']??'') ?>)
      </option>
      <?php endwhile; ?>
    </select>
  </div>

  <?php if ($selectedStudent): ?>
  <!-- Student summary -->
  <div class="alert alert-info d-flex align-items-center gap-3 mb-4">
    <i class="fa-solid fa-user-circle fa-2x"></i>
    <div>
      <strong><?= h($selectedStudent['name']) ?></strong> &nbsp;·&nbsp;
      <?= h($selectedStudent['class_name']??'—') ?> &nbsp;·&nbsp;
      Roll: <?= h($selectedStudent['roll_no']) ?>
      <br>
      <span class="text-danger fw-semibold">Outstanding: <?= fmtMoney(studentOutstanding($student_id)) ?></span>
    </div>
  </div>

  <?php if (empty($outstandingFees)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-check-circle me-2"></i>No outstanding fees for this student!</div>
  <?php else: ?>
  <form method="POST">
    <input type="hidden" name="student_id" value="<?= $student_id ?>">

    <!-- Outstanding fee list -->
    <h6 class="fw-semibold mb-3">Outstanding Fees (select to pay)</h6>
    <div class="table-responsive mb-4">
      <table class="table table-bordered align-middle">
        <thead class="table-light"><tr>
          <th width="40"><input type="checkbox" id="checkAll" onclick="toggleAll(this)"></th>
          <th>Period</th><th>Fee Type</th><th>Total Amount</th><th>Already Paid</th><th>Remaining</th><th>Pay Now</th>
        </tr></thead>
        <tbody>
        <?php foreach($outstandingFees as $i => $f):
          $remaining = $f['amount'] - $f['paid_amount'];
        ?>
          <tr>
            <td>
              <input type="checkbox" class="fee-check" name="fee_ids[]" value="<?= $f['id'] ?>" checked
                     onchange="updateTotal()">
            </td>
            <td><?= monthName($f['month']).' '.$f['year'] ?>
              <?php if($f['is_carried_forward']): ?><span class="badge bg-warning text-dark">CF</span><?php endif; ?>
            </td>
            <td><?= h($f['fee_name']) ?></td>
            <td><?= fmtMoney($f['amount']) ?></td>
            <td class="text-success"><?= fmtMoney($f['paid_amount']) ?></td>
            <td class="text-danger fw-semibold"><?= fmtMoney($remaining) ?></td>
            <td>
              <input type="number" step="0.01" min="0" max="<?= $remaining ?>"
                     name="pay_amounts[]"
                     class="form-control form-control-sm pay-amount"
                     style="width:120px"
                     value="<?= number_format($remaining,2,'.','') ?>"
                     onchange="updateTotal()">
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="table-primary fw-bold">
            <td colspan="6" class="text-end">Total to pay:</td>
            <td><span id="totalPayLabel" class="fs-5 text-primary"><?= fmtMoney(array_sum(array_map(fn($f)=>$f['amount']-$f['paid_amount'],$outstandingFees))) ?></span></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Payment details -->
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Payment Date & Time</label>
        <input type="datetime-local" name="payment_date" class="form-control"
               value="<?= date('Y-m-d\TH:i') ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Payment Method</label>
        <select name="payment_method" class="form-select">
          <option value="cash">Cash</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="cheque">Cheque</option>
          <option value="online">Online</option>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label fw-semibold">Received By</label>
        <input type="text" name="received_by" class="form-control" value="Cashier">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Notes (optional)</label>
        <input type="text" name="notes" class="form-control" placeholder="Any additional notes…">
      </div>
      <div class="col-12 mt-2">
        <button type="submit" class="btn btn-success px-5 btn-lg"
                onclick="return confirm('Confirm payment and generate receipt?')">
          <i class="fa-solid fa-receipt me-2"></i>Record Payment & Generate Receipt
        </button>
      </div>
    </div>
  </form>
  <?php endif; ?>
  <?php endif; ?>
</div>
</div>

<script>
const currency = '<?= getSetting("currency","SAR") ?> ';
function toggleAll(cb) {
    document.querySelectorAll('.fee-check').forEach(c => { c.checked = cb.checked; });
    updateTotal();
}
function updateTotal() {
    let total = 0;
    document.querySelectorAll('.fee-check').forEach((cb, i) => {
        if (cb.checked) {
            const inp = document.querySelectorAll('.pay-amount')[i];
            total += parseFloat(inp?.value || 0);
        }
    });
    document.getElementById('totalPayLabel').textContent = currency + total.toFixed(2);
}
</script>

<?php require_once 'includes/footer.php'; ?>
