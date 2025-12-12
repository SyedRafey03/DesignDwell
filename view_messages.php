<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "design_dwell";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM contact_messages ORDER BY created_at DESC";
$result = $conn->query($sql);

echo "<h2>Contact Messages</h2>";
echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Email</th><th>Message</th><th>Timestamp</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['id']}</td><td>{$row['name']}</td><td>{$row['email']}</td><td>{$row['message']}</td><td>{$row['created_at']}</td></tr>";
}

echo "</table>";

$conn->close();
?>
