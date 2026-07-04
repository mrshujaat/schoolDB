<?php
// =========================================================
//  Database Configuration — edit credentials here
// =========================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // ← change if you have a MySQL password
define('DB_NAME', 'school_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("
    <div style='font-family:sans-serif;max-width:600px;margin:60px auto;padding:30px;
                background:#fff3cd;border:2px solid #ffc107;border-radius:8px;'>
      <h3 style='color:#856404;margin:0 0 10px'>⚠ Database Connection Failed</h3>
      <p style='color:#533f03'><strong>Error:</strong> ".$conn->connect_error."</p>
      <p style='color:#533f03'>Please check your MySQL credentials in <code>config.php</code>
         and make sure you have run <code>setup.sql</code>.</p>
    </div>");
}
$conn->set_charset("utf8mb4");

// ─── helper: get a setting value ──────────────────────────
function getSetting($key, $default = '') {
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $r = $stmt->get_result();
    if ($r && $r->num_rows > 0) return $r->fetch_assoc()['setting_value'];
    return $default;
}

session_start();
