<?php
require_once 'config.php';
require_once 'functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: notifications.php'); exit; }

$stmt = $conn->prepare("
    SELECT n.*, c.name AS class_name
    FROM notifications n LEFT JOIN classes c ON n.target_class=c.id
    WHERE n.id=?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$notif = $stmt->get_result()->fetch_assoc();
if (!$notif) { header('Location: notifications.php'); exit; }

$schoolName    = getSetting('school_name', 'School');
$schoolTagline = getSetting('school_tagline', 'Excellence in Education');
$schoolAddress = getSetting('school_address', '');
$schoolPhone   = getSetting('school_phone', '');
$schoolEmail   = getSetting('school_email', '');

$typeConfig = [
    'holiday' => ['color'=>'#10b981', 'label'=>'Holiday Notice'],
    'exam'    => ['color'=>'#ef4444', 'label'=>'Examination Notice'],
    'event'   => ['color'=>'#3b82f6', 'label'=>'Event Announcement'],
    'urgent'  => ['color'=>'#ef4444', 'label'=>'URGENT NOTICE'],
    'fee'     => ['color'=>'#f59e0b', 'label'=>'Fee Notice'],
    'general' => ['color'=>'#6366f1', 'label'=>'General Notice'],
];
$tc = $typeConfig[$notif['type']] ?? $typeConfig['general'];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($notif['title']) ?> — <?= h($schoolName) ?></title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 13px; color: #1a1a2e; background: #f5f5f5;
  }
  .notice-page {
    width: 210mm; min-height: 297mm;
    margin: 20px auto; background: #fff;
    padding: 35px 40px; box-shadow: 0 4px 20px rgba(0,0,0,.15);
  }

  /* Letterhead */
  .letterhead {
    display: flex; align-items: center; justify-content: space-between;
    border-bottom: 3px solid #1a2e4a; padding-bottom: 18px; margin-bottom: 10px;
  }
  .school-logo {
    width: 70px; height: 70px;
    background: linear-gradient(135deg,#1a2e4a,#3b82f6);
    border-radius: 50%; display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 28px; font-weight: 900; flex-shrink: 0;
  }
  .school-info { flex: 1; padding: 0 18px; }
  .school-name { font-size: 22px; font-weight: 800; color: #1a2e4a; }
  .school-tagline { font-size: 12px; color: #64748b; margin-top: 2px; }
  .school-contact { font-size: 11px; color: #64748b; margin-top: 5px; }

  /* Notice metadata strip */
  .notice-meta {
    display: flex; justify-content: space-between;
    font-size: 11px; color: #64748b; padding: 8px 0 16px;
    border-bottom: 1px solid #e2e8f0; margin-bottom: 24px;
  }
  .notice-meta span { display: flex; align-items: center; gap: 5px; }

  /* Type badge */
  .notice-type-badge {
    display: inline-block;
    background: <?= $tc['color'] ?>; color: #fff;
    padding: 4px 14px; border-radius: 20px;
    font-size: 11px; font-weight: 700; letter-spacing: .08em;
    text-transform: uppercase; margin-bottom: 16px;
  }

  /* Ref line */
  .ref-line {
    font-size: 11.5px; color: #64748b; margin-bottom: 20px;
  }
  .ref-line span { font-weight: 700; color: #1a2e4a; }

  /* Subject / Title */
  .notice-subject {
    font-size: 18px; font-weight: 800; color: #1a2e4a;
    border-left: 4px solid <?= $tc['color'] ?>;
    padding-left: 14px; margin-bottom: 24px;
    line-height: 1.4;
  }

  /* Salutation */
  .salutation {
    font-size: 13px; margin-bottom: 16px; color: #1a2e4a;
  }

  /* Body */
  .notice-body {
    font-size: 13.5px; line-height: 1.85; color: #1a1a2e;
    white-space: pre-wrap; text-align: justify;
    margin-bottom: 28px;
  }

  /* Closing */
  .closing { font-size: 13px; color: #1a1a2e; margin-bottom: 50px; }

  /* Signature */
  .sig-section {
    border-top: 1.5px solid #1a2e4a;
    padding-top: 12px; width: 200px;
  }
  .sig-name { font-weight: 700; font-size: 13px; color: #1a2e4a; }
  .sig-title { font-size: 11px; color: #64748b; margin-top: 2px; }

  /* Footer */
  .notice-footer {
    position: absolute; bottom: 35px; left: 40px; right: 40px;
    border-top: 1px dashed #cbd5e1; padding-top: 10px;
    font-size: 10px; color: #94a3b8;
    display: flex; justify-content: space-between;
  }

  /* Urgent styling */
  <?php if ($notif['type'] === 'urgent'): ?>
  .notice-subject { color: #ef4444; }
  .notice-page { border-top: 6px solid #ef4444; }
  <?php endif; ?>

  /* Action bar */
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
  .btn-back  { background: rgba(255,255,255,.15); color: #fff; }

  @media print {
    body { background: #fff !important; }
    .action-bar { display: none !important; }
    .notice-page { margin: 0; box-shadow: none; padding: 25px 30px; }
    @page { margin: 12mm; size: A4; }
  }
</style>
</head>
<body>

<!-- Action Bar -->
<div class="action-bar">
  <span style="font-weight:600;font-size:14px;">
    📢 <?= h($notif['title']) ?>
  </span>
  <div>
    <button class="btn btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
    <button class="btn btn-back" onclick="window.close()">✕ Close</button>
  </div>
</div>
<div style="height:52px;"></div>

<div class="notice-page" style="position:relative;padding-bottom:80px">

  <!-- Letterhead -->
  <div class="letterhead">
    <div class="school-logo"><?= mb_substr($schoolName,0,1) ?></div>
    <div class="school-info">
      <div class="school-name"><?= h($schoolName) ?></div>
      <div class="school-tagline"><?= h($schoolTagline) ?></div>
      <div class="school-contact">
        <?php if ($schoolAddress) echo h($schoolAddress).' &nbsp;|&nbsp; '; ?>
        <?php if ($schoolPhone)   echo 'Tel: '.h($schoolPhone).' &nbsp;|&nbsp; '; ?>
        <?php if ($schoolEmail)   echo h($schoolEmail); ?>
      </div>
    </div>
  </div>

  <!-- Metadata strip -->
  <div class="notice-meta">
    <span>📅 Date: <?= date('d F Y', strtotime($notif['created_at'])) ?></span>
    <span>🕐 Time: <?= date('h:i A', strtotime($notif['created_at'])) ?></span>
    <span>👤 Issued by: <?= h($notif['issued_by']) ?></span>
    <span>🎯 To: <?= $notif['class_name'] ? h($notif['class_name']).' Students' : 'All Students & Parents' ?></span>
  </div>

  <!-- Type badge -->
  <div class="notice-type-badge"><?= $tc['label'] ?></div>

  <!-- Reference line -->
  <div class="ref-line">
    Ref No: <span><?= h($schoolName) ?>/NOTIF/<?= date('Y') ?>/<?= str_pad($notif['id'],4,'0',STR_PAD_LEFT) ?></span>
  </div>

  <!-- Subject -->
  <div class="notice-subject">
    Subject: <?= h($notif['title']) ?>
  </div>

  <!-- Salutation -->
  <div class="salutation">
    Dear <?= $notif['class_name'] ? h($notif['class_name']).' Students and Parents,' : 'Students, Parents, and Guardians,' ?>
  </div>

  <!-- Body -->
  <div class="notice-body"><?= nl2br(h($notif['message'])) ?></div>

  <!-- Closing -->
  <div class="closing">
    <p>We appreciate your cooperation and understanding.</p>
    <br>
    <p>Thank you.</p>
    <br><br>
  </div>

  <!-- Signature -->
  <div class="sig-section">
    <div class="sig-name"><?= h($notif['issued_by']) ?></div>
    <div class="sig-title"><?= h($schoolName) ?></div>
    <div class="sig-title"><?= date('d M Y', strtotime($notif['created_at'])) ?></div>
  </div>

  <!-- Page Footer -->
  <div class="notice-footer">
    <span><?= h($schoolName) ?> — Official Notice</span>
    <span>Date: <?= date('d M Y', strtotime($notif['created_at'])) ?> | Ref: <?= h($schoolName) ?>/<?= date('Y') ?>/<?= str_pad($notif['id'],4,'0',STR_PAD_LEFT) ?></span>
    <span>Page 1 of 1</span>
  </div>

</div>

<script>
<?php if (isset($_GET['print'])): ?>
window.addEventListener('load', () => setTimeout(() => window.print(), 600));
<?php endif; ?>
</script>
</body>
</html>
