<?php
// =========================================================
//  Global helper functions
// =========================================================

// ─── Flash messages ───────────────────────────────────────
function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function getFlash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $cls = $f['type'] === 'success' ? 'success' : ($f['type'] === 'error' ? 'danger' : 'warning');
        return "<div class='alert alert-{$cls} alert-dismissible fade show' role='alert'>
                  {$f['msg']}
                  <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                </div>";
    }
    return '';
}

// ─── Currency formatting ──────────────────────────────────
function fmtMoney($amount, $currency = null) {
    global $conn;
    if ($currency === null) $currency = getSetting('currency', 'SAR');
    return $currency . ' ' . number_format((float)$amount, 2);
}

// ─── Grade from percentage ────────────────────────────────
function getGrade($pct) {
    if ($pct >= 90) return 'A+';
    if ($pct >= 80) return 'A';
    if ($pct >= 70) return 'B+';
    if ($pct >= 60) return 'B';
    if ($pct >= 50) return 'C';
    if ($pct >= 40) return 'D';
    return 'F';
}
function gradeColor($grade) {
    switch ($grade) {
        case 'A+': case 'A': return 'success';
        case 'B+': case 'B': return 'primary';
        case 'C':             return 'warning';
        case 'D':             return 'secondary';
        default:              return 'danger';
    }
}

// ─── Month name ───────────────────────────────────────────
function monthName($m) {
    return date('F', mktime(0,0,0,(int)$m,1));
}

// ─── Generate receipt number ─────────────────────────────
function generateReceiptNo() {
    global $conn;
    $prefix = getSetting('receipt_prefix', 'RCP');
    $year   = date('Y');
    $r = $conn->query("SELECT COUNT(*) AS cnt FROM receipts WHERE YEAR(payment_date)=$year");
    $cnt = ($r ? (int)$r->fetch_assoc()['cnt'] : 0) + 1;
    return $prefix . '-' . $year . '-' . str_pad($cnt, 4, '0', STR_PAD_LEFT);
}

// ─── Student's total outstanding fee ─────────────────────
function studentOutstanding($student_id) {
    global $conn;
    $sid = (int)$student_id;
    $r = $conn->query(
        "SELECT COALESCE(SUM(amount - paid_amount),0) AS due
         FROM student_fees WHERE student_id=$sid AND status != 'paid'"
    );
    return $r ? (float)$r->fetch_assoc()['due'] : 0;
}

// ─── Generate monthly fees for a student ─────────────────
function generateMonthlyFees($student_id, $month, $year) {
    global $conn;
    $sid  = (int)$student_id;
    $mon  = (int)$month;
    $yr   = (int)$year;

    // Get class_id
    $sr = $conn->query("SELECT class_id FROM students WHERE id=$sid LIMIT 1");
    if (!$sr || $sr->num_rows === 0) return false;
    $class_id = (int)$sr->fetch_assoc()['class_id'];
    if (!$class_id) return false;

    $ay = getSetting('academic_year', '2024-25');

    // Get fee structure for this class
    $fsr = $conn->query(
        "SELECT fs.fee_type_id, fs.amount
         FROM fee_structures fs
         JOIN fee_types ft ON ft.id = fs.fee_type_id
         WHERE fs.class_id=$class_id AND fs.academic_year='$ay'
           AND ft.category='monthly' AND ft.is_active=1"
    );
    if (!$fsr) return false;

    $due_date = date('Y-m-' . date('t', mktime(0,0,0,$mon,1,$yr)), mktime(0,0,0,$mon,1,$yr));

    while ($row = $fsr->fetch_assoc()) {
        $ft_id  = (int)$row['fee_type_id'];
        $amount = (float)$row['amount'];
        // Skip if already exists
        $chk = $conn->query("SELECT id FROM student_fees
                              WHERE student_id=$sid AND fee_type_id=$ft_id
                                AND month=$mon AND year=$yr LIMIT 1");
        if ($chk && $chk->num_rows > 0) continue;
        $stmt = $conn->prepare(
            "INSERT INTO student_fees (student_id,fee_type_id,amount,month,year,due_date,status)
             VALUES (?,?,?,?,?,?,'unpaid')"
        );
        $stmt->bind_param('iidiss', $sid, $ft_id, $amount, $mon, $yr, $due_date);
        $stmt->execute();
    }
    return true;
}

// ─── XSS-safe output ─────────────────────────────────────
function h($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }

// ─── Redirect helper ─────────────────────────────────────
function redirect($url) { header("Location: $url"); exit; }

// ─── Pagination helper ───────────────────────────────────
function paginate($total, $page, $perPage = 20) {
    $pages  = (int)ceil($total / $perPage);
    $offset = ($page - 1) * $perPage;
    return ['pages' => $pages, 'offset' => $offset, 'perPage' => $perPage];
}
