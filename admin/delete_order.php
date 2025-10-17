<?php
// admin/delete_order.php
session_start();
include __DIR__ . '/../config.php';

// require admin login
if (!isset($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}

// validate id
$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
if ($id <= 0) {
    $_SESSION['flash_admin_msg'] = 'Invalid order id.';
    header('Location: orders.php');
    exit;
}

// optional: CSRF protection if you implement tokens (not required here because admin only)
// If you want stricter safety, change link to POST and check token here.

try {
    // Start transaction
    $mysqli->begin_transaction();

    // Fetch items to restore stock
    $stmt = $mysqli->prepare("SELECT product_id, qty FROM order_items WHERE order_id = ?");
    if (!$stmt) throw new Exception('DB prepare failed: '.$mysqli->error);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $items = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Restore stock for each product (if you track stock)
    $updStock = $mysqli->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    if (!$updStock) throw new Exception('DB prepare failed (stock): '.$mysqli->error);
    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $qty = (int)$it['qty'];
        if ($pid > 0 && $qty > 0) {
            $updStock->bind_param('ii', $qty, $pid);
            if (!$updStock->execute()) throw new Exception('Failed to restore stock: '.$updStock->error);
        }
    }
    $updStock->close();

    // Delete order_items
    $delItems = $mysqli->prepare("DELETE FROM order_items WHERE order_id = ?");
    if (!$delItems) throw new Exception('DB prepare failed (delete items): '.$mysqli->error);
    $delItems->bind_param('i', $id);
    if (!$delItems->execute()) throw new Exception('Failed to delete order items: '.$delItems->error);
    $delItems->close();

    // If you store uploaded payment_proofs, optionally remove file from disk.
    // Fetch payment_proof filename (if exists) and remove file (non-fatal)
    $stmt2 = $mysqli->prepare("SELECT payment_proof FROM orders WHERE id = ? LIMIT 1");
    if ($stmt2) {
        $stmt2->bind_param('i', $id);
        $stmt2->execute();
        $row = $stmt2->get_result()->fetch_assoc();
        $stmt2->close();
        if (!empty($row['payment_proof'])) {
            // adjust path if you store proofs elsewhere
            $fn = __DIR__ . '/../assets/uploads/' . basename($row['payment_proof']);
            if (is_file($fn)) {
                @unlink($fn); // ignore failure
            }
        }
    }

    // Delete order row
    $delOrder = $mysqli->prepare("DELETE FROM orders WHERE id = ? LIMIT 1");
    if (!$delOrder) throw new Exception('DB prepare failed (delete order): '.$mysqli->error);
    $delOrder->bind_param('i', $id);
    if (!$delOrder->execute()) throw new Exception('Failed to delete order: '.$delOrder->error);
    $delOrder->close();

    // Commit
    $mysqli->commit();

    $_SESSION['flash_admin_msg'] = "Order #{$id} deleted successfully.";
    header('Location: orders.php');
    exit;

} catch (Exception $e) {
    $mysqli->rollback();
    error_log('Admin delete_order error: '.$e->getMessage());
    $_SESSION['flash_admin_msg'] = "Failed to delete order: " . htmlspecialchars($e->getMessage());
    header('Location: orders.php');
    exit;
}
