<?php
// contact.php
header('Content-Type: application/json');
require 'config.php';

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email= isset($_POST['email']) ? trim($_POST['email']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if ($name === '' || $email === '' || $message === '') {
    echo json_encode(['status'=>'error','message'=>'Please fill all fields']);
    exit;
}

// simple email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status'=>'error','message'=>'Invalid email']);
    exit;
}

$stmt = $mysqli->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
if (!$stmt) {
    echo json_encode(['status'=>'error','message'=>'Prepare failed: '.$mysqli->error]);
    exit;
}
$stmt->bind_param('sss', $name, $email, $message);
if ($stmt->execute()) {
    echo json_encode(['status'=>'success','message'=>'Message received. Thank you!']);
} else {
    echo json_encode(['status'=>'error','message'=>'Database error: '.$stmt->error]);
}
$stmt->close();
$mysqli->close();
