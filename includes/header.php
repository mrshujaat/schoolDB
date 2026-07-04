<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
$schoolName = getSetting('school_name', 'School');
$currentPage = basename($_SERVER['PHP_SELF']);
function navLink($href, $icon, $label, $current) {
    $active = (basename($href) === $current) ? 'active' : '';
    return "<li class='nav-item'>
              <a class='nav-link $active' href='$href'>
                <i class='$icon me-2'></i>$label
              </a>
            </li>";
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle ?? 'Dashboard') ?> — <?= h($schoolName) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<style>
:root{--sidebar:#1a2e4a;--sidebar-hover:#243d5e;--accent:#3b82f6;--accent2:#10b981;}
*{box-sizing:border-box;}
body{margin:0;font-family:'Segoe UI',system-ui,sans-serif;background:#f1f5f9;min-height:100vh;}
/* Sidebar */
#sidebar{width:260px;min-height:100vh;background:var(--sidebar);position:fixed;top:0;left:0;z-index:999;
         display:flex;flex-direction:column;transition:.3s;}
#sidebar .brand{padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,.1);}
#sidebar .brand h5{color:#fff;margin:0;font-size:1rem;font-weight:700;}
#sidebar .brand small{color:rgba(255,255,255,.5);font-size:.75rem;}
#sidebar .nav{flex:1;padding:12px 0;overflow-y:auto;}
#sidebar .nav-item .nav-link{color:rgba(255,255,255,.75);padding:9px 20px;font-size:.875rem;
  display:flex;align-items:center;transition:.2s;}
#sidebar .nav-item .nav-link:hover,#sidebar .nav-item .nav-link.active{
  background:var(--sidebar-hover);color:#fff;}
#sidebar .nav-item .nav-link.active{border-left:3px solid var(--accent);}
#sidebar .nav-section{color:rgba(255,255,255,.35);font-size:.7rem;font-weight:700;letter-spacing:.1em;
  text-transform:uppercase;padding:14px 20px 4px;}
#sidebar .nav-item .nav-link i{width:20px;text-align:center;}
/* Main */
#main{margin-left:260px;min-height:100vh;display:flex;flex-direction:column;}
#topbar{background:#fff;border-bottom:1px solid #e2e8f0;padding:12px 28px;
        display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
#topbar h4{margin:0;font-size:1.05rem;font-weight:600;color:#1e293b;}
#topbar .topbar-right{display:flex;align-items:center;gap:14px;}
.topbar-school{font-size:.8rem;color:#64748b;}
.content-area{padding:28px;flex:1;}
/* Cards */
.stat-card{border:0;border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.08);}
.stat-card .icon-box{width:52px;height:52px;border-radius:10px;display:flex;
  align-items:center;justify-content:center;font-size:1.3rem;}
/* Tables */
.table-card{background:#fff;border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.08);overflow:hidden;}
.table-card .card-header{background:#fff;border-bottom:1px solid #f1f5f9;padding:16px 20px;}
.badge-status-paid{background:#dcfce7;color:#166534;}
.badge-status-partial{background:#fef9c3;color:#854d0e;}
.badge-status-unpaid{background:#fee2e2;color:#991b1b;}
/* Notification types */
.notif-holiday{border-left:4px solid #6366f1;}
.notif-exam   {border-left:4px solid #f59e0b;}
.notif-fee    {border-left:4px solid #10b981;}
.notif-event  {border-left:4px solid #3b82f6;}
.notif-urgent {border-left:4px solid #ef4444;}
.notif-general{border-left:4px solid #94a3b8;}
/* Form */
.form-card{background:#fff;border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.08);padding:28px;}
@media print {
    #sidebar,#topbar,.no-print{display:none!important;}
    #main{margin-left:0!important;}
    .content-area{padding:0!important;}
}
@media(max-width:768px){#sidebar{width:0;overflow:hidden;}#main{margin-left:0;}}
</style>
</head>
<body>
<!-- SIDEBAR -->
<nav id="sidebar">
  <div class="brand">
    <h5><i class="fa-solid fa-graduation-cap me-2"></i><?= h($schoolName) ?></h5>
    <small><?= h(getSetting('academic_year','')) ?> Academic Year</small>
  </div>
  <ul class="nav flex-column">
    <?= navLink('../index.php',       'fa-solid fa-gauge-high',        'Dashboard',      $currentPage) ?>
    <li class="nav-section">Students</li>
    <?= navLink('../students.php',    'fa-solid fa-users',             'Student List',   $currentPage) ?>
    <?= navLink('../student_form.php','fa-solid fa-user-plus',         'Add Student',    $currentPage) ?>
    <li class="nav-section">Finance</li>
    <?= navLink('../fees.php',        'fa-solid fa-money-bill-wave',   'Fee Overview',   $currentPage) ?>
    <?= navLink('../fee_structure.php','fa-solid fa-sliders',          'Fee Structure',  $currentPage) ?>
    <?= navLink('../receipts.php',    'fa-solid fa-receipt',           'All Receipts',   $currentPage) ?>
    <li class="nav-section">Examinations</li>
    <?= navLink('../phase_tests.php', 'fa-solid fa-flask',             'Phase Tests',    $currentPage) ?>
    <?= navLink('../term_results.php','fa-solid fa-chart-bar',         'Term Results',   $currentPage) ?>
    <li class="nav-section">Academic</li>
    <?= navLink('../curriculum.php',  'fa-solid fa-book-open',         'Curriculum',     $currentPage) ?>
    <?= navLink('../notifications.php','fa-solid fa-bell',             'Notifications',  $currentPage) ?>
    <li class="nav-section">System</li>
    <?= navLink('../settings.php',    'fa-solid fa-gear',              'Settings',       $currentPage) ?>
  </ul>
</nav>
<!-- MAIN WRAPPER -->
<div id="main">
  <div id="topbar">
    <h4><?= h($pageTitle ?? 'Dashboard') ?></h4>
    <div class="topbar-right">
      <span class="topbar-school"><i class="fa-solid fa-calendar-days me-1"></i><?= date('D, d M Y') ?></span>
    </div>
  </div>
  <div class="content-area">
    <?= getFlash() ?>
