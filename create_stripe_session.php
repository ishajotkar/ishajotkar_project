<?php
// create_stripe_session.php
// Creates a Stripe Checkout Session from the current session cart.
// Expects: session with user_id and cart, config.php with DB and STRIPE_SECRET_KEY, STRIPE_SUCCESS_URL, STRIPE_CANCEL_URL
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// composer autoload check
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    http_response_code(500);
    echo json_encode(['error' => 'Server not configured: missing vendor/autoload.php']);
    exit;
}
require_once __DIR__ . '/vendor/autoload.php';

// ensure Stripe secret key constant exists
if (!defined('STRIPE_SECRET_KEY') || empty(STRIPE_SECRET_KEY)) {
    http_response_code(500);
    echo json_encode(['error' => 'Stripe secret key not configured on server.']);
    exit;
}

\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Require login
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Login required']);
    exit;
}
$user_id = (int) $_SESSION['user_id'];

// Validate cart exists
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Cart is empty']);
    exit;
}

// Read posted delivery details (basic server-side validation)
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address_text = trim($_POST['address_text'] ?? '');

if ($name === '' || $phone === '' || $address_text === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing delivery details']);
    exit;
}

// Build line items and compute total (verify prices from DB to prevent tampering)
$line_items_for_stripe = [];
$items_for_db = [];
$total = 0.0;

// prepare statement once
$productStmt = $mysqli->prepare("SELECT id, name, price, stock FROM products WHERE id = ? LIMIT 1");
if (!$productStmt) {
    http_response_code(500);
    echo json_encode(['error' => 'DB error: failed to prepare statement']);
    exit;
}

foreach ($_SESSION['cart'] as $pid => $qty) {
    $pid = (int)$pid;
    $qty = (int)$qty;
    if ($qty <= 0) continue;

    $productStmt->bind_param('i', $pid);
    $productStmt->execute();
    $res = $productStmt->get_result();
    $p = $res->fetch_assoc();
    if (!$p) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid product in cart: ' . $pid]);
        exit;
    }

    // Optional stock check
    if (isset($p['stock']) && (int)$p['stock'] < $qty) {
        http_response_code(400);
        echo json_encode(['error' => 'Not enough stock for product: ' . $p['name']]);
        exit;
    }

    $price = (float)$p['price']; // price in your store currency (now using USD)
    $line_total = $price * $qty;
    $total += $line_total;

    // Stripe unit_amount is in the smallest currency unit (cents for USD)
    $unit_amount = (int) round($price * 100);

    $line_items_for_stripe[] = [
        'price_data' => [
            'currency' => 'usd', // US Stripe account — keep as USD
            'product_data' => [
                'name' => $p['name']
            ],
            'unit_amount' => $unit_amount,
        ],
        'quantity' => $qty,
    ];

    $items_for_db[] = [
        'product_id' => (int)$p['id'],
        'qty' => $qty,
        'price' => $price,
        'name' => $p['name']
    ];
}
$productStmt->close();

// Create order in DB (status pending) and order_items in a transaction
$mysqli->begin_transaction();
try {
    $ins = $mysqli->prepare("INSERT INTO orders (user_id, name, phone, address, total, payment_method, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
    if (!$ins) throw new Exception('DB prepare failed for orders insert: ' . $mysqli->error);
    $pm = 'Stripe';
    $ins->bind_param('isssds', $user_id, $name, $phone, $address_text, $total, $pm);
    if (!$ins->execute()) throw new Exception('Insert order failed: ' . $ins->error);
    $order_id = $ins->insert_id;
    $ins->close();

    $it = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
    if (!$it) throw new Exception('DB prepare failed for order_items: ' . $mysqli->error);
    foreach ($items_for_db as $itdata) {
        $it->bind_param('iiid', $order_id, $itdata['product_id'], $itdata['qty'], $itdata['price']);
        if (!$it->execute()) throw new Exception('Insert order_item failed: ' . $it->error);
    }
    $it->close();

    $mysqli->commit();
} catch (Exception $e) {
    $mysqli->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Order creation failed: ' . $e->getMessage()]);
    exit;
}

// Create Stripe Checkout Session
try {
    // Ensure success/cancel URL constants exist
    $success_url = defined('STRIPE_SUCCESS_URL') && STRIPE_SUCCESS_URL ? STRIPE_SUCCESS_URL : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/order_success.php?session_id={CHECKOUT_SESSION_ID}');
    $cancel_url  = defined('STRIPE_CANCEL_URL') && STRIPE_CANCEL_URL ? STRIPE_CANCEL_URL : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/checkout.php');

    $session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'mode' => 'payment',
        'line_items' => $line_items_for_stripe,
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
        'metadata' => [
            'app_order_id' => $order_id,
            'user_id' => $user_id
        ],
    ]);

    // Persist the stripe session id back to the order row so order_success or webhooks can find it easily
    try {
        $u = $mysqli->prepare("UPDATE orders SET stripe_session_id = ? WHERE id = ?");
        if ($u) {
            $u->bind_param('si', $session->id, $order_id);
            $u->execute();
            $u->close();
        }
    } catch (Exception $ex) {
        // non-fatal — session created successfully but DB update failed; log if you have logging
        // you can still find the order via metadata in Stripe
    }

    echo json_encode(['id' => $session->id,  'url' => $session->url ?? null, 'app_order_id' => $order_id]);
    exit;

} catch (\Stripe\Exception\ApiErrorException $e) {
    // Stripe-specific API error
    http_response_code(500);
    // Consider logging $e->getMessage() into server logs
    echo json_encode(['error' => 'Stripe API error: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
}
