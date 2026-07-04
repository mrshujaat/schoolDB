<?php
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: students.php'); exit; }
require_once 'config.php';
require_once 'functions.php';
$r = $conn->query("SELECT s.*, c.name AS class_name FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=$id LIMIT 1");
if (!$r || $r->num_rows === 0) { header('Location: students.php'); exit; }
$student = $r->fetch_assoc();
$pageTitle = h($student['name']);
require_once 'includes/header.php';

// Fee records
$fees = $conn->query(
    "SELECT sf.*, ft.name AS fee_name, ft.category
     FROM student_fees sf JOIN fee_types ft ON ft.id=sf.fee_type_id
     WHERE sf.student_id=$id ORDER BY sf.year DESC, sf.month DESC"
);
// Phase test results
$phaseResults = $conn->query(
    "SELECT ptr.*, pt.name AS test_name, pt.total_marks, pt.test_date,
            sub.name AS subject_name, t.name AS term_name
     FROM phase_test_results ptr
     JOIN phase_tests pt ON pt.id=ptr.phase_test_id
     LEFT JOIN subjects sub ON sub.id=ptr.subject_id
     LEFT JOIN terms t ON t.id=pt.term_id
     WHERE ptr.student_id=$id
     ORDER BY pt.test_date DESC, pt.name"
);
// Term results
$termResults = $conn->query(
    "SELECT tr.*, t.name AS term_name, t.term_number, t.passing_percentage,
            sub.name AS subject_name
     FROM term_results tr
     JOIN terms t ON t.id=tr.term_id
     LEFT JOIN subjects sub ON sub.id=tr.subject_id
     WHERE tr.student_id=$id
     ORDER BY t.term_number, sub.name"
);
// Receipts
$receipts = $conn->query(
    "SELECT * FROM receipts WHERE student_id=$id ORDER BY payment_date DESC"
);
$outstanding = studentOutstanding($id);
?>

<!-- Student Header -->
<div class="form-card mb-4 p-4 d-flex flex-wrap gap-4 align-items-center">
  <div class="d-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
       style="width:72px;height:72px;background:#3b82f6;font-size:1.8rem">
    <?= strtoupper(substr($student['name'],0,1)) ?>
  </div>
  <div class="flex-grow-1">
    <h4 class="mb-1 fw-bold"><?= h($student['name']) ?></h4>
    <div class="text-muted small d-flex flex-wrap gap-3">
      <span><i class="fa-solid fa-id-badge me-1 text-primary"></i><?= h($student['roll_no']) ?></span>
      <span><i class="fa-solid fa-school me-1 text-success"></i><?= h($student['class_name']??'—') ?> — Section <?= h($student['section']) ?></span>
      <?php if($student['phone']): ?><span><i class="fa-solid fa-phone me-1"></i><?= h($student['phone']) ?></span><?php endif; ?>
      <span class="badge bg-<?= $student['status']==='active'?'success':'secondary' ?>"><?= ucfirst($student['status']) ?></span>
    </div>
  </div>
  <div class="text-end">
    <?php if ($outstanding > 0): ?>
      <div class="text-danger fw-bold fs-5"><?= fmtMoney($outstanding) ?></div>
      <small class="text-danger">Outstanding</small>
    <?php else: ?>
      <div class="text-success fw-bold"><i class="fa-solid fa-check-circle me-1"></i>Fees Clear</div>
    <?php endif; ?>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="student_form.php?id=<?= $id ?>" class="btn btn-warning btn-sm"><i class="fa-solid fa-pencil me-1"></i>Edit</a>
    <a href="payment.php?student_id=<?= $id ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-dollar-sign me-1"></i>Pay</a>
    <a href="students.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
  </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="studentTabs">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-info">
    <i class="fa-solid fa-circle-info me-1"></i>Profile</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-fees">
    <i class="fa-solid fa-money-bill-wave me-1"></i>Fee History</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-phase">
    <i class="fa-solid fa-flask me-1"></i>Phase Tests</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-terms">
    <i class="fa-solid fa-chart-bar me-1"></i>Term Results</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-receipts">
    <i class="fa-solid fa-receipt me-1"></i>Receipts</button></li>
</ul>

<div class="tab-content">

<!-- Profile Tab -->
<div class="tab-pane fade show active" id="tab-info">
  <div class="form-card">
    <div class="row g-4">
      <div class="col-md-6">
        <h6 class="fw-semibold text-muted border-bottom pb-2 mb-3">Personal Details</h6>
        <table class="table table-sm table-borderless">
          <tr><th class="text-muted" width="40%">Full Name</th><td><?= h($student['name']) ?></td></tr>
          <tr><th class="text-muted">Date of Birth</th><td><?= $student['dob'] ? date('d M Y',strtotime($student['dob'])) : '—' ?></td></tr>
          <tr><th class="text-muted">Gender</th><td><?= ucfirst($student['gender']) ?></td></tr>
          <tr><th class="text-muted">Father's Name</th><td><?= h($student['father_name']?:'—') ?></td></tr>
          <tr><th class="text-muted">Mother's Name</th><td><?= h($student['mother_name']?:'—') ?></td></tr>
        </table>
      </div>
      <div class="col-md-6">
        <h6 class="fw-semibold text-muted border-bottom pb-2 mb-3">Academic & Contact</h6>
        <table class="table table-sm table-borderless">
          <tr><th class="text-muted" width="40%">Class</th><td><?= h($student['class_name']??'—') ?> — Section <?= h($student['section']) ?></td></tr>
          <tr><th class="text-muted">Admission Date</th><td><?= $student['admission_date'] ? date('d M Y',strtotime($student['admission_date'])) : '—' ?></td></tr>
          <tr><th class="text-muted">Phone</th><td><?= h($student['phone']?:'—') ?></td></tr>
          <tr><th class="text-muted">Email</th><td><?= h($student['email']?:'—') ?></td></tr>
          <tr><th class="text-muted">Address</th><td><?= h($student['address']?:'—') ?></td></tr>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Fee History Tab -->
<div class="tab-pane fade" id="tab-fees">
  <div class="table-card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h6 class="mb-0 fw-semibold">Fee History</h6>
      <a href="payment.php?student_id=<?= $id ?>" class="btn btn-success btn-sm">
        <i class="fa-solid fa-plus me-1"></i>Record Payment
      </a>
    </div>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr>
          <th>Fee Type</th><th>Period</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Due Date</th><th>Status</th>
        </tr></thead>
        <tbody>
        <?php while($f=$fees->fetch_assoc()):
          $remaining = $f['amount'] - $f['paid_amount'];
          $sc = $f['status']==='paid'?'paid':($f['status']==='partial'?'partial':'unpaid');
        ?>
          <tr class="<?= $remaining>0 && strtotime($f['due_date']??'') < time() ? 'table-danger' : '' ?>">
            <td><?= h($f['fee_name']) ?>
              <?php if($f['is_carried_forward']): ?>
                <span class="badge bg-warning text-dark ms-1" title="Carried from previous month">CF</span>
              <?php endif; ?>
            </td>
            <td><?= monthName($f['month']).' '.$f['year'] ?></td>
            <td><?= fmtMoney($f['amount']) ?></td>
            <td class="text-success"><?= fmtMoney($f['paid_amount']) ?></td>
            <td class="<?= $remaining>0?'text-danger fw-semibold':'' ?>"><?= fmtMoney($remaining) ?></td>
            <td><?= $f['due_date'] ? date('d M Y',strtotime($f['due_date'])) : '—' ?></td>
            <td><span class="badge badge-status-<?= $sc ?>"><?= ucfirst($f['status']) ?></span></td>
          </tr>
        <?php endwhile; ?>
        <?php if($fees->num_rows===0): ?><tr><td colspan="7" class="text-center text-muted py-3">No fee records found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Phase Tests Tab -->
<div class="tab-pane fade" id="tab-phase">
  <div class="table-card">
    <div class="card-header"><h6 class="mb-0 fw-semibold">Phase Test Results</h6></div>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr>
          <th>Test</th><th>Term</th><th>Subject</th><th>Obtained / Total</th><th>%</th><th>Grade</th><th>Remarks</th>
        </tr></thead>
        <tbody>
        <?php while($p=$phaseResults->fetch_assoc()):
          $pct = $p['total_marks'] > 0 ? round(($p['obtained_marks']/$p['total_marks'])*100,1) : 0;
          $grade = getGrade($pct);
        ?>
          <tr>
            <td><?= h($p['test_name']) ?> <small class="text-muted d-block"><?= $p['test_date']?date('d M Y',strtotime($p['test_date'])):'—' ?></small></td>
            <td><?= h($p['term_name']??'—') ?></td>
            <td><?= h($p['subject_name']??'All') ?></td>
            <td><?= h($p['obtained_marks']) ?> / <?= h($p['total_marks']) ?></td>
            <td><?= $pct ?>%</td>
            <td><span class="badge bg-<?= gradeColor($grade) ?>"><?= $grade ?></span></td>
            <td class="text-muted small"><?= h($p['remarks']??'') ?></td>
          </tr>
        <?php endwhile; ?>
        <?php if($phaseResults->num_rows===0): ?><tr><td colspan="7" class="text-center text-muted py-3">No phase test results found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Term Results Tab -->
<div class="tab-pane fade" id="tab-terms">
  <?php
  $terms3 = $conn->query("SELECT * FROM terms ORDER BY term_number");
  while($term=$terms3->fetch_assoc()):
    $tresults = $conn->query(
        "SELECT tr.*, sub.name AS subject_name
         FROM term_results tr LEFT JOIN subjects sub ON sub.id=tr.subject_id
         WHERE tr.student_id=$id AND tr.term_id={$term['id']}"
    );
    $totalObt=0; $totalMarks=0;
    $tmpRows=[];
    while($tr=$tresults->fetch_assoc()){
        $totalObt+=$tr['obtained_marks']; $totalMarks+=$tr['total_marks']; $tmpRows[]=$tr;
    }
    $overallPct = $totalMarks>0 ? round(($totalObt/$totalMarks)*100,1) : 0;
    $overallPass = $overallPct >= $term['passing_percentage'];
    $isFinal = $term['term_number']==3;
  ?>
  <div class="table-card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h6 class="mb-0 fw-semibold"><?= h($term['name']) ?></h6>
      <?php if(count($tmpRows)>0): ?>
        <span class="badge bg-<?= $overallPass?'success':'danger' ?> px-3 py-2">
          <?= $overallPct ?>% — <?= $overallPass?'PASS':'FAIL' ?>
          <?php if($isFinal && $overallPass): ?> &nbsp;▶ Promoted<?php endif; ?>
        </span>
      <?php endif; ?>
    </div>
    <?php if(count($tmpRows)>0): ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Subject</th><th>Total</th><th>Obtained</th><th>%</th><th>Grade</th><th>Pass</th><th>Remarks</th></tr></thead>
        <tbody>
        <?php foreach($tmpRows as $tr):
          $pct2 = $tr['total_marks']>0 ? round(($tr['obtained_marks']/$tr['total_marks'])*100,1) : 0;
          $g2 = $tr['grade'] ?: getGrade($pct2);
        ?>
        <tr>
          <td><?= h($tr['subject_name']??'General') ?></td>
          <td><?= $tr['total_marks'] ?></td>
          <td><?= $tr['obtained_marks'] ?></td>
          <td><?= $pct2 ?>%</td>
          <td><span class="badge bg-<?= gradeColor($g2) ?>"><?= $g2 ?></span></td>
          <td><?= $tr['is_pass'] ? '<span class="text-success">✓</span>' : '<span class="text-danger">✗</span>' ?></td>
          <td class="text-muted small"><?= h($tr['remarks']??'') ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="table-light fw-semibold">
          <td>TOTAL</td><td><?= $totalMarks ?></td><td><?= $totalObt ?></td>
          <td><?= $overallPct ?>%</td>
          <td><span class="badge bg-<?= gradeColor(getGrade($overallPct)) ?>"><?= getGrade($overallPct) ?></span></td>
          <td colspan="2"><?= $isFinal?"<strong>".($overallPass?'✅ PROMOTED':'❌ FAILED')."</strong>":'' ?></td>
        </tr>
        </tbody>
      </table>
    </div>
    <?php else: ?><p class="text-muted p-3">No results entered for this term.</p><?php endif; ?>
  </div>
  <?php endwhile; ?>
</div>

<!-- Receipts Tab -->
<div class="tab-pane fade" id="tab-receipts">
  <div class="table-card">
    <div class="card-header"><h6 class="mb-0 fw-semibold">Payment Receipts</h6></div>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr>
          <th>Receipt #</th><th>Date & Time</th><th>Amount</th><th>Method</th><th>By</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php while($rc=$receipts->fetch_assoc()): ?>
        <tr>
          <td><code><?= h($rc['receipt_no']) ?></code></td>
          <td><?= date('d M Y, H:i',strtotime($rc['payment_date'])) ?></td>
          <td class="fw-semibold text-success"><?= fmtMoney($rc['total_amount']) ?></td>
          <td><?= ucfirst(str_replace('_',' ',$rc['payment_method'])) ?></td>
          <td><?= h($rc['received_by']) ?></td>
          <td>
            <a href="receipt_view.php?id=<?= urlencode($rc['receipt_no']) ?>" class="btn btn-sm btn-outline-primary">View</a>
            <a href="print_receipt.php?id=<?= urlencode($rc['receipt_no']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
          </td>
        </tr>
        <?php endwhile; ?>
        <?php if($receipts->num_rows===0): ?><tr><td colspan="6" class="text-center text-muted py-3">No receipts yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div><!-- tab-content -->

<?php require_once 'includes/footer.php'; ?>
