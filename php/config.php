<?php
// ==== DATABASE CONNECTION SETTINGS ====
$host = "localhost"; 
$user = "root";          // XAMPP / Laragon default user
$pass = "";              // XAMPP / Laragon default password
$db   = "design_dwell";  // <<< YOUR DATABASE NAME

// Connect to MySQL
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>
<?php
// config.php - DB connection (used by other PHP scripts)
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';          // default XAMPP password (often empty)
$db_name = 'design_dwell';
$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_errno) {
    header('Content-Type: application/json', true, 500);
    echo json_encode(['status'=>'error','message'=>'DB connect failed: '.$mysqli->connect_error]);
    exit;
}
$mysqli->set_charset('utf8mb4');
?>
