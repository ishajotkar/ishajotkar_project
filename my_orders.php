<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: user_login.php?redirect=my_orders.php');
    exit;
}
$user_id = (int)$_SESSION['user_id'];

include 'header.php';
?>
<div class="container mt-4">
  <h3>My Orders</h3>

  <?php
  // optional message after actions
  if (!empty($_GET['msg']) && $_GET['msg'] === 'deleted') {
      echo '<div class="alert alert-success">Order deleted successfully.</div>';
  }

  $stmt = $mysqli->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
  $stmt->bind_param('i', $user_id);
  $stmt->execute();
  $res = $stmt->get_result();
  if (!$res->num_rows) {
      echo "<p>You have no orders yet. <a href='products.php'>Shop now</a></p>";
  } else {
      while ($o = $res->fetch_assoc()) {
          $status = htmlspecialchars($o['status'] ?? 'pending');
          $payment_status = htmlspecialchars($o['payment_status'] ?? '');
          $order_id = (int)$o['id'];

          echo '<div class="card mb-3"><div class="card-body">';
          echo "<h5>Order #{$order_id} <small class='text-muted'>".htmlspecialchars($o['created_at'])."</small></h5>";
          echo "<p>Status: <strong>". $status ."</strong></p>";

          // fetch items
          $it = $mysqli->prepare("SELECT oi.*, p.name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
          $it->bind_param('i', $order_id);
          $it->execute();
          $items = $it->get_result();
          echo '<ul class="list-unstyled">';
          $subtotal = 0.0;
          while ($row = $items->fetch_assoc()) {
              $qty = intval($row['qty'] ?? $row['quantity'] ?? 0);
              $pname = htmlspecialchars($row['name'] ?? 'Product');
              $price = number_format((float)$row['price'],2);
              $line = $qty * (float)$row['price'];
              $subtotal += $line;
              echo "<li>{$pname} &times; {$qty} — ₹{$price}</li>";
          }
          echo '</ul>';
          echo '<p><strong>Total: ₹'.number_format($o['total'],2)."</strong></p>";

          // View details button
          echo '<a class="btn btn-sm btn-outline-primary" href="order_success.php?id='.$order_id.'">View details</a> ';

          // Show delete button if order is not paid
          $ps_lower = strtolower($o['payment_status'] ?? '');
          $st_lower = strtolower($o['status'] ?? '');
          $can_delete = !($ps_lower === 'paid' || $st_lower === 'paid');

          if ($can_delete) {
              // delete form
              echo '<form method="post" action="delete_order.php" onsubmit="return confirm(\'Delete this order? This cannot be undone.\');" style="display:inline-block; margin-left:8px;">';
              echo '<input type="hidden" name="order_id" value="'. $order_id .'">';
              echo '<input type="hidden" name="csrf_token" value="'. htmlspecialchars($_SESSION['csrf_token']) .'">';
              echo '<button type="submit" class="btn btn-sm btn-danger">Delete order</button>';
              echo '</form>';
          } else {
              echo '<span class="ms-2 text-muted small">Paid orders cannot be deleted.</span>';
          }

          echo '</div></div>';
      }
  }
  ?>
</div>
<?php include 'footer.php'; ?>
