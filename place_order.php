<?php
// place_order.php (supports COD, Stripe, UPI proof upload)
if (session_status() === PHP_SESSION_NONE) session_start();
include 'config.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

// require login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['after_login_redirect'] = $_SERVER['REQUEST_URI'];
    header('Location: user_login.php?redirect=checkout.php');
    exit;
}
$user_id = (int) $_SESSION['user_id'];

// require cart
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

/*
 * ===== SANITIZE SESSION CART =====
 * Remove entries with non-positive quantities or invalid product ids.
 * This prevents zero-qty orders slipping through.
 */
$clean_cart = [];
foreach ($_SESSION['cart'] as $pid => $qty) {
    $pid = (int)$pid;
    $qty = (int)$qty;
    if ($pid > 0 && $qty > 0) {
        $clean_cart[$pid] = $qty;
    }
}
$_SESSION['cart'] = $clean_cart;

if (empty($_SESSION['cart'])) {
    die('Your cart is empty. Please add items before placing an order.');
}

// basic sanitization of form fields
$customer_name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address_text = trim($_POST['address'] ?? $_POST['address_text'] ?? '');
$payment_method = trim($_POST['payment_method'] ?? 'COD'); // 'COD', 'Stripe', 'UPI'

// validate required fields
if ($customer_name === '' || $phone === '' || $address_text === '') {
    die('Missing required fields. Please go back and fill all details.');
}

// compute total and verify items from DB (validation pass)
$total = 0.0;
$items = []; // each: ['product_id'=>int,'qty'=>int,'price'=>float]

foreach ($_SESSION['cart'] as $pid => $qty) {
    $pid = (int)$pid;
    $qty = (int)$qty;
    if ($pid <= 0 || $qty <= 0) continue;

    $stmt = $mysqli->prepare("SELECT id, price, stock FROM products WHERE id = ? LIMIT 1");
    if (!$stmt) { die('Prepare failed: '.$mysqli->error); }
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$p) {
        die('Product not found (id='.$pid.'). Please refresh cart.');
    }

    // If stock info present, enforce it
    $stock = isset($p['stock']) ? (int)$p['stock'] : null;
    if ($stock !== null && $stock <= 0) {
        die('Product (id '.$pid.') is out of stock. Remove it from cart before placing order.');
    }
    if ($stock !== null && $qty > $stock) {
        die('Requested quantity for product ID '.$pid.' exceeds available stock (available: '.$stock.'). Please update your cart.');
    }

    $price = (float)$p['price'];
    $line = $price * $qty;
    $total += $line;
    $items[] = ['product_id'=>$pid, 'qty'=>$qty, 'price'=>$price];
}

// final safety checks
if (count($items) === 0) {
    die('Your cart is empty or invalid.');
}
if ($total <= 0.0) {
    die('Order total invalid. Please check cart quantities.');
}

// prepare to store uploaded proof (if UPI)
$uploaded_proof_filename = null;
if (strtolower($payment_method) === 'upi') {
    if (!empty($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
        // validate file
        $allowed_ext = ['jpg','jpeg','png','webp'];
        $namef = $_FILES['payment_proof']['name'];
        $ext = strtolower(pathinfo($namef, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            die('Invalid screenshot format. Please upload JPG/PNG/WebP.');
        }
        if ($_FILES['payment_proof']['size'] > 6 * 1024 * 1024) {
            die('Screenshot too large. Max 6MB allowed.');
        }
        $uploadDir = __DIR__ . '/uploads/payments/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $safeName = 'order_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploadDir . $safeName)) {
            error_log('Failed to move uploaded proof: ' . $_FILES['payment_proof']['name']);
            die('Could not save uploaded proof. Check folder permissions.');
        }
        $uploaded_proof_filename = $safeName;
    } else {
        die('Please upload a screenshot/proof of UPI payment before placing the order.');
    }
}

// make sure orders table has payment_status and payment_proof columns if missing - try safe alter (optional)
$check = $mysqli->query("SHOW COLUMNS FROM `orders` LIKE 'payment_status'");
if ($check && $check->num_rows === 0) {
    $mysqli->query("ALTER TABLE `orders` ADD COLUMN payment_status VARCHAR(50) DEFAULT NULL");
}
$check2 = $mysqli->query("SHOW COLUMNS FROM `orders` LIKE 'payment_proof'");
if ($check2 && $check2->num_rows === 0) {
    $mysqli->query("ALTER TABLE `orders` ADD COLUMN payment_proof VARCHAR(255) DEFAULT NULL");
}

// Start transaction
$mysqli->begin_transaction();

try {
    // Determine payment status default
    $ps = 'pending';
    if (strtolower($payment_method) === 'cod') $ps = 'paid';
    if (strtolower($payment_method) === 'upi') $ps = 'paid';
    // Stripe remains pending until webhook or explicit verification

    // Insert order
    $ins = $mysqli->prepare("INSERT INTO orders (user_id, name, phone, address, total, payment_method, payment_status, payment_proof, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    if (!$ins) throw new Exception('Prepare (orders) failed: '.$mysqli->error);
    $pm = $payment_method;
    $proof_for_db = $uploaded_proof_filename ?? null;
    $ins->bind_param('isssdsss', $user_id, $customer_name, $phone, $address_text, $total, $pm, $ps, $proof_for_db);
    if (!$ins->execute()) throw new Exception('Execute (orders) failed: '.$ins->error);
    $order_id = $ins->insert_id;
    $ins->close();

    // Insert order_items and decrement stock safely
    $it_stmt = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
    if (!$it_stmt) throw new Exception('Prepare (order_items) failed: '.$mysqli->error);

    // use guarded update to prevent negative stock; fail if not enough stock at update time
    $dec_stmt = $mysqli->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
    if (!$dec_stmt) throw new Exception('Prepare (update stock) failed: '.$mysqli->error);

    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $qty = (int)$it['qty'];
        $price = (float)$it['price'];

        $it_stmt->bind_param('iiid', $order_id, $pid, $qty, $price);
        if (!$it_stmt->execute()) throw new Exception('Execute (order_items) failed: '.$it_stmt->error);

        // decrease stock; the WHERE guard ensures no negative stock
        $dec_stmt->bind_param('iii', $qty, $pid, $qty);
        if (!$dec_stmt->execute()) throw new Exception('Execute (update stock) failed: '.$dec_stmt->error);
        if ($dec_stmt->affected_rows === 0) {
            // Race condition or stock insufficient now -> abort
            throw new Exception('Stock changed while placing order for product id '.$pid.'. Order aborted.');
        }
    }

    $it_stmt->close();
    $dec_stmt->close();

    // Commit DB
    $mysqli->commit();

    // clear cart
    unset($_SESSION['cart']);

    // After order created:
    if (strtolower($payment_method) === 'stripe') {
        // existing stripe flow: create checkout session
        require_once __DIR__ . '/vendor/autoload.php';
        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
        $line_items = [];
        foreach ($items as $it) {
            $productStmt = $mysqli->prepare("SELECT name FROM products WHERE id = ? LIMIT 1");
            $productStmt->bind_param('i', $it['product_id']);
            $productStmt->execute();
            $res = $productStmt->get_result()->fetch_assoc();
            $productStmt->close();
            $pname = $res['name'] ?? 'Product';
            $amount = (int)round($it['price'] * 100); // cents/paise depending on currency
            $line_items[] = [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => ['name' => $pname],
                    'unit_amount' => $amount,
                ],
                'quantity' => $it['qty'],
            ];
        }
        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'line_items' => $line_items,
            'success_url' => STRIPE_SUCCESS_URL,
            'cancel_url'  => STRIPE_CANCEL_URL,
            'metadata' => ['app_order_id' => $order_id],
        ]);
        // save session id
        $upd = $mysqli->prepare("UPDATE orders SET stripe_session_id = ? WHERE id = ?");
        $sid = $session->id;
        $upd->bind_param('si', $sid, $order_id);
        $upd->execute();
        $upd->close();

        // redirect to stripe checkout
        header('Location: ' . $session->url);
        exit;
    } else {
        // COD or UPI -> both handled locally, show success page
        header('Location: order_success.php?id=' . intval($order_id));
        exit;
    }

} catch (Exception $e) {
    $mysqli->rollback();
    error_log('Order placement failed: '.$e->getMessage());
    die('Failed to place order. Please try again or contact support. Error: '.htmlspecialchars($e->getMessage()));
}
