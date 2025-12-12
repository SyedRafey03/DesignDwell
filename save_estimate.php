<?php
// save_estimate.php
header('Content-Type: application/json');
require 'config.php';

// require POST
$area   = isset($_POST['area']) ? (float)$_POST['area'] : 0.0;
$rooms  = isset($_POST['rooms']) ? (int)$_POST['rooms'] : 1;
$style  = isset($_POST['style']) ? trim($_POST['style']) : '';
$quality= isset($_POST['quality']) ? trim($_POST['quality']) : '';
$extras = isset($_POST['extras']) ? $_POST['extras'] : null; // expected JSON string or simple string
$total  = isset($_POST['total']) ? (float)$_POST['total'] : 0.0;

// Basic validation
if ($area <= 0 || $total <= 0) {
    echo json_encode(['status'=>'error','message'=>'Invalid area or total.']);
    exit;
}

// If extras is not valid JSON, store as JSON null or string
$extras_json = null;
if ($extras !== null) {
    // if it's JSON string, keep; if not, convert to JSON string
    if (is_string($extras)) {
        // validate JSON
        $decoded = json_decode($extras, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $extras_json = json_encode($decoded, JSON_UNESCAPED_UNICODE);
        } else {
            // store simple object
            $extras_json = json_encode(['raw' => $extras], JSON_UNESCAPED_UNICODE);
        }
    } else {
        $extras_json = json_encode($extras, JSON_UNESCAPED_UNICODE);
    }
}

$stmt = $mysqli->prepare("INSERT INTO estimator_requests (area, rooms, style, quality, extras, total_cost) VALUES (?, ?, ?, ?, ?, ?)");
if (!$stmt) {
    echo json_encode(['status'=>'error','message'=>'Prepare failed: '.$mysqli->error]);
    exit;
}
$stmt->bind_param('disssd', $area, $rooms, $style, $quality, $extras_json, $total);

if ($stmt->execute()) {
    echo json_encode(['status'=>'success','message'=>'Estimate saved','id'=>$stmt->insert_id]);
} else {
    echo json_encode(['status'=>'error','message'=>'Execute failed: '.$stmt->error]);
}
$stmt->close();
$mysqli->close();
