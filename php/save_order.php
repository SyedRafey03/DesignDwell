<?php
// save_order.php
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

// Accept JSON body or FormData
$input = null;
$raw = file_get_contents('php://input');
if ($raw) {
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE) $input = $decoded;
}
// fallback to POST (FormData)
if ($input === null) $input = $_POST;

// expected: { customer_name, customer_email, subtotal, taxes, total, items: [ {id, name, price, qty, meta} ] }
$customer_name  = isset($input['customer_name']) ? trim($input['customer_name']) : null;
$customer_email = isset($input['customer_email']) ? trim($input['customer_email']) : null;
$subtotal       = isset($input['subtotal']) ? (float)$input['subtotal'] : 0.0;
$taxes          = isset($input['taxes']) ? (float)$input['taxes'] : 0.0;
$total          = isset($input['total']) ? (float)$input['total'] : 0.0;
$items          = isset($input['items']) ? $input['items'] : [];

// Basic validation
if (!is_array($items) || count($items) === 0) {
    echo json_encode(['status'=>'error','message'=>'Cart is empty.']);
    exit;
}

// generate an order reference (simple)
$order_ref = 'DD' . time() . rand(100,999);

// Start transaction
$mysqli->begin_transaction();

try {
    $meta = json_encode(['source'=>'web_cart'], JSON_UNESCAPED_UNICODE);

    $ins = $mysqli->prepare("INSERT INTO orders (order_ref, customer_name, customer_email, subtotal, taxes, total, meta) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$ins) throw new Exception('Prepare orders failed: ' . $mysqli->error);
    $ins->bind_param('sssddds', $order_ref, $customer_name, $customer_email, $subtotal, $taxes, $total, $meta);
    if (!$ins->execute()) throw new Exception('Execute orders failed: ' . $ins->error);
    $order_id = $ins->insert_id;
    $ins->close();

    // Insert items
    $stmt = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, product_name, unit_price, qty, line_total, meta) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) throw new Exception('Prepare items failed: ' . $mysqli->error);

    foreach ($items as $it) {
        $pid = isset($it['id']) ? substr($it['id'],0,100) : null;
        $pname = isset($it['name']) ? substr($it['name'],0,255) : null;
        $unit = isset($it['price']) ? (float)$it['price'] : 0.0;
        $qty = isset($it['qty']) ? (int)$it['qty'] : 1;
        $line = $unit * $qty;
        $meta_item = json_encode(isset($it['meta']) ? $it['meta'] : null, JSON_UNESCAPED_UNICODE);
        $stmt->bind_param('issdids', $order_id, $pid, $pname, $unit, $qty, $line, $meta_item);
        if (!$stmt->execute()) throw new Exception('Execute item failed: ' . $stmt->error);
    }
    $stmt->close();

    $mysqli->commit();

    echo json_encode(['status'=>'success','message'=>'Order saved','order_ref'=>$order_ref,'order_id'=>$order_id]);
} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
$mysqli->close();
