<?php
// debug_cart.php - paste into project root and open in browser while logged-in and with items in cart
session_start();
include 'config.php';
header('Content-Type: text/plain');

echo "=== SESSION INFO ===\n";
echo "PHPSESSID cookie: " . ($_COOKIE[session_name()] ?? '(none)') . "\n";
echo "Session id: " . session_id() . "\n\n";

echo "=== SESSION CART ===\n";
print_r($_SESSION['cart'] ?? []);
echo "\n";

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $pid => $qty) {
        $pid = (int)$pid;
        $stmt = $mysqli->prepare("SELECT id,name,price,stock FROM products WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        echo "---- DB PRODUCT ID: {$pid} ----\n";
        if ($p) {
            echo "id: {$p['id']}\n";
            echo "name: {$p['name']}\n";
            echo "price: {$p['price']}\n";
            echo "stock: {$p['stock']}\n";
        } else {
            echo "Product not found in DB\n";
        }
        echo "qty in session: " . intval($qty) . "\n\n";
    }
}
