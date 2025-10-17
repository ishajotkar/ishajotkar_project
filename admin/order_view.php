<?php
// admin/order_view.php
session_start();
include __DIR__ . '/../config.php';

// admin auth check (same as your dashboard)
if (!isset($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}

// basic helpers
function money($v){ return '₹' . number_format((float)$v, 2); }

// handle admin actions (mark paid)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['order_id'])) {
    $action = $_POST['action'];
    $order_id = (int)$_POST['order_id'];

    if ($action === 'mark_paid') {
        $u = $mysqli->prepare("UPDATE orders SET payment_status = 'paid', status = 'paid' WHERE id = ? LIMIT 1");
        if ($u) {
            $u->bind_param('i', $order_id);
            $u->execute();
            $u->close();
            $_SESSION['flash_admin_msg'] = "Order #{$order_id} marked as paid.";
        } else {
            $_SESSION['flash_admin_msg'] = "DB error: " . $mysqli->error;
        }
        header('Location: order_view.php?id=' . $order_id);
        exit;
    }
}

include __DIR__ . '/../header.php';

// get id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo '<div class="container my-4"><div class="alert alert-danger">Invalid order id.</div></div>';
    include __DIR__ . '/../footer.php';
    exit;
}

// flash message
$flash = '';
if (!empty($_SESSION['flash_admin_msg'])) {
    $flash = $_SESSION['flash_admin_msg'];
    unset($_SESSION['flash_admin_msg']);
}

// fetch order
$stmt = $mysqli->prepare("SELECT o.*, u.username AS customer_username FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ? LIMIT 1");
if (!$stmt) {
    echo '<div class="container my-4"><div class="alert alert-danger">DB error: '.$mysqli->error.'</div></div>';
    include __DIR__ . '/../footer.php';
    exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo '<div class="container my-4"><div class="alert alert-danger">Order not found.</div></div>';
    include __DIR__ . '/../footer.php';
    exit;
}

// fetch items
$it = $mysqli->prepare("SELECT oi.*, p.name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
$it->bind_param('i', $id);
$it->execute();
$items = $it->get_result();
?>
<div class="container my-4">
  <?php if ($flash): ?>
    <div class="alert alert-info"><?php echo htmlspecialchars($flash); ?></div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-start mb-3">
    <div>
      <h3>Order #<?php echo (int)$order['id']; ?></h3>
      <div class="text-muted">Placed: <?php echo htmlspecialchars($order['created_at'] ?? ''); ?></div>
      <div class="text-muted">Customer: <?php echo htmlspecialchars($order['customer_username'] ?? ($order['name'] ?? '')); ?></div>
    </div>
    <div class="text-end">
      <a href="orders.php" class="btn btn-outline-secondary">Back to orders</a>
      <a href="delete_order.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete order #<?php echo (int)$order['id']; ?>? This cannot be undone.');">Delete</a>
    </div>
  </div>

  <div class="row">
    <div class="col-md-8">
      <h5>Items</h5>
      <ul class="list-group mb-3">
        <?php while ($row = $items->fetch_assoc()): 
            $qty = (int)($row['qty'] ?? 0);
            $pname = $row['name'] ?? 'Product';
            $unit = (float)($row['price'] ?? 0.0);
            $line = $qty * $unit;
        ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <?php echo htmlspecialchars($pname); ?> <small class="text-muted">x <?php echo $qty; ?></small>
            <span><?php echo money($line); ?></span>
          </li>
        <?php endwhile; ?>
        <li class="list-group-item d-flex justify-content-between">
          <strong>Total</strong>
          <strong><?php echo money($order['total']); ?></strong>
        </li>
      </ul>

      <h5>Delivery address</h5>
      <div class="card p-3 mb-3">
        <?php echo nl2br(htmlspecialchars($order['address_text'] ?? $order['address'] ?? '')); ?>
      </div>

      <h5>Payment details</h5>
      <div class="card p-3 mb-3">
        <p><strong>Method:</strong> <?php echo htmlspecialchars($order['payment_method'] ?? 'COD'); ?></p>
        <p><strong>Status:</strong>
          <?php
            $ps = $order['payment_status'] ?? 'pending';
            $cls = ($ps === 'paid') ? 'text-success' : (($ps === 'pending') ? 'text-warning' : 'text-muted');
            echo '<span class="'.$cls.'"><strong>'.htmlspecialchars($ps).'</strong></span>';
          ?>
        </p>
        <?php if (!empty($order['stripe_session_id'])): ?>
          <p><strong>Stripe session:</strong> <?php echo htmlspecialchars($order['stripe_session_id']); ?></p>
        <?php endif; ?>
        <?php if (!empty($order['stripe_payment_intent_id'])): ?>
          <p><strong>Payment intent:</strong> <?php echo htmlspecialchars($order['stripe_payment_intent_id']); ?></p>
        <?php endif; ?>
      </div>

      <?php if (!empty($order['payment_proof'])): ?>
        <h5>Payment proof (uploaded)</h5>
        <div class="card p-3 mb-3">
          <?php
            // If your payment_proof is stored as filename in uploads/ directory:
            $proof = $order['payment_proof'];
            $proofPath = (strpos($proof, 'http') === 0) ? $proof : (BASE_URL . '/assets/uploads/payments' . ltrim($proof, '/'));
          ?>
          <a href="<?php echo htmlspecialchars($proofPath); ?>" target="_blank">
            <img src="<?php echo htmlspecialchars($proofPath); ?>" alt="proof" style="max-width:100%;height:auto;border:1px solid #eee;padding:6px;border-radius:6px;">
          </a>
        </div>
      <?php endif; ?>

    </div>

    <div class="col-md-4">
      <div class="card p-3 mb-3">
        <h6>Quick admin actions</h6>
        <form method="post" onsubmit="return confirm('Mark order #<?php echo (int)$order['id']; ?> as PAID?');">
          <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
          <input type="hidden" name="action" value="mark_paid">
          <button class="btn btn-success w-100 mb-2" type="submit">Mark as paid</button>
        </form>
        
        <a class="btn btn-outline-info w-100" href="orders.php">Back to orders</a>
      </div>

      <div class="card p-3">
        <h6>Meta</h6>
        <p><strong>Order ID:</strong> <?php echo (int)$order['id']; ?></p>
        <p><strong>Created:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone'] ?? ''); ?></p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
