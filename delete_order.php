<?php
// delete_order.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_orders.php');
    exit;
}

// require login
if (!isset($_SESSION['user_id'])) {
    header('Location: user_login.php?redirect=my_orders.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$order_id = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
$csrf = $_POST['csrf_token'] ?? '';

// Validate basic inputs
if (!$order_id || empty($csrf) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    die('Invalid request.');
}

// Fetch order and check ownership + status
$stmt = $mysqli->prepare("SELECT id, user_id, status, payment_status, stripe_session_id FROM orders WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die('Order not found.');
}
if ((int)$order['user_id'] !== $user_id) {
    die('Permission denied.');
}

// prevent deleting paid orders
$payment_status = strtolower($order['payment_status'] ?? '');
$order_status = strtolower($order['status'] ?? '');
if ($payment_status === 'paid' || $order_status === 'paid') {
    die('Cannot delete a paid order.');
}

// Begin transaction: restore stock, delete order_items, delete order
$mysqli->begin_transaction();

try {
    // Get items for this order
    $it = $mysqli->prepare("SELECT product_id, qty FROM order_items WHERE order_id = ?");
    $it->bind_param('i', $order_id);
    $it->execute();
    $res = $it->get_result();
    $items = $res->fetch_all(MYSQLI_ASSOC);
    $it->close();

    // restore product stock
    $upd_stock = $mysqli->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    foreach ($items as $row_item) {
        $pid = (int)$row_item['product_id'];
        $qty = (int)$row_item['qty'];
        if ($qty > 0) {
            $upd_stock->bind_param('ii', $qty, $pid);
            $upd_stock->execute();
        }
    }
    $upd_stock->close();

    // delete order_items
    $d1 = $mysqli->prepare("DELETE FROM order_items WHERE order_id = ?");
    $d1->bind_param('i', $order_id);
    $d1->execute();
    $d1->close();

    // delete order
    $d2 = $mysqli->prepare("DELETE FROM orders WHERE id = ? AND user_id = ?");
    $d2->bind_param('ii', $order_id, $user_id);
    $d2->execute();
    $d2->close();

    $mysqli->commit();

    // Redirect back with success (we'll use a query param to show messages)
    header('Location: my_orders.php?msg=deleted');
    exit;

} catch (Exception $e) {
    $mysqli->rollback();
    error_log('Delete order failed: ' . $e->getMessage());
    die('Failed to delete order. Contact support.');
}
