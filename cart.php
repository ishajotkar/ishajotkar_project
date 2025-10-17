<?php
// cart.php - robust cart UI (clamps to stock, removes invalid items, shows ₹)
if (session_status() == PHP_SESSION_NONE) session_start();
include 'config.php';

// Remove single item (GET)
if (isset($_REQUEST['remove'])) {
    $rid = (int)$_REQUEST['remove'];
    if (isset($_SESSION['cart'][$rid])) {
        unset($_SESSION['cart'][$rid]);
    }
    header('Location: cart.php');
    exit;
}

// Clear entire cart
if (isset($_GET['clear']) && $_GET['clear'] == '1') {
    unset($_SESSION['cart']);
    header('Location: cart.php');
    exit;
}

// Update quantities (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    // Build a new cart from validated user input
    $new_cart = $_SESSION['cart'] ?? [];

    if (!is_array($_POST['qty'])) {
        // nothing valid submitted
        header('Location: cart.php');
        exit;
    }

    foreach ($_POST['qty'] as $pid => $q) {
        $pid = (int)$pid;
        $q = (int)$q;

        if ($pid <= 0) continue;

        // if user sets zero or negative => remove item
        if ($q <= 0) {
            unset($new_cart[$pid]);
            continue;
        }

        // check stock and clamp quantity
        $stmt = $mysqli->prepare("SELECT stock FROM products WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $pid);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $stock = isset($r['stock']) ? (int)$r['stock'] : 0;
            if ($stock <= 0) {
                // out of stock -> remove
                unset($new_cart[$pid]);
            } else {
                if ($q > $stock) $q = $stock;
                $new_cart[$pid] = $q;
            }
        } else {
            // DB error - fallback to requested qty
            $new_cart[$pid] = $q;
        }
    }

    // store back the validated cart
    $_SESSION['cart'] = $new_cart;
    header('Location: cart.php');
    exit;
}
?>

<?php include 'header.php'; ?>
<div class="container mt-4">
  <h2>Your Cart</h2>

  <?php
  if (empty($_SESSION['cart'])) {
      echo '<div class="alert alert-info">Your cart is empty. <a href="products.php">Continue shopping</a></div>';
  } else {
      // prepare list of ids to fetch, preserve original order
      $ids = array_map('intval', array_keys($_SESSION['cart']));
      // protect against empty
      if (count($ids) === 0) {
          echo '<div class="alert alert-info">Your cart is empty. <a href="products.php">Continue shopping</a></div>';
          include 'footer.php';
          exit;
      }

      // Build placeholders & types
      $placeholders = implode(',', array_fill(0, count($ids), '?'));
      $types = str_repeat('i', count($ids));

      // Prepare statement dynamically
      $sql = 'SELECT id, name, price, image, stock FROM products WHERE id IN (' . $placeholders . ')';
      $stmt = $mysqli->prepare($sql);
      if (!$stmt) {
          echo '<div class="alert alert-danger">DB error fetching cart items. Please try again.</div>';
          include 'footer.php';
          exit;
      }

      // bind params dynamically
      $bind_names = [];
      $bind_names[] = $types;
      foreach ($ids as $k => $id) {
          $varName = 'id' . $k;
          $$varName = $id;
          $bind_names[] = &$$varName;
      }
      // call_user_func_array requires references
      call_user_func_array([$stmt, 'bind_param'], $bind_names);

      $stmt->execute();
      $res = $stmt->get_result();

      // Build products map so we can show in cart order and detect missing products
      $products = [];
      while ($p = $res->fetch_assoc()) {
          $products[(int)$p['id']] = $p;
      }
      $stmt->close();

      // render form
      echo '<form method="post" action="cart.php">';
      echo '<input type="hidden" name="update_cart" value="1">';
      echo '<table class="table table-bordered align-middle">';
      echo '<thead><tr><th>Image</th><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr></thead><tbody>';

      $total = 0.0;
      foreach ($ids as $pid) {
          if (!isset($products[$pid])) {
              // product missing from DB, remove from session cart to keep consistent
              unset($_SESSION['cart'][$pid]);
              continue;
          }
          $p = $products[$pid];
          $qty_in_cart = isset($_SESSION['cart'][$pid]) ? (int)$_SESSION['cart'][$pid] : 0;

          // defensive: if session had zero or negative - remove
          if ($qty_in_cart <= 0) {
              unset($_SESSION['cart'][$pid]);
              continue;
          }

          // clamp quantity to stock (defensive)
          $stock = isset($p['stock']) ? (int)$p['stock'] : 0;
          if ($stock <= 0) {
              // remove if stock zero
              unset($_SESSION['cart'][$pid]);
              continue;
          }
          if ($qty_in_cart > $stock) {
              $qty_in_cart = $stock;
              // update session immediately so checkout sees same number
              $_SESSION['cart'][$pid] = $stock;
          }

          $subtotal = $qty_in_cart * (float)$p['price'];
          $total += $subtotal;

          echo '<tr>';
          echo '<td><img src="'.htmlspecialchars($p['image']).'" style="height:60px;width:80px;object-fit:cover"></td>';
          echo '<td>'.htmlspecialchars($p['name']).'</td>';
          echo '<td>₹'.number_format($p['price'],2).'</td>';
          echo '<td>
                  <input type="number" name="qty['.$p['id'].']" value="'.$qty_in_cart.'" min="1" max="'.max(1,$stock).'" class="form-control" style="width:100px;">
                  <div class="small text-muted">Available: '.intval($stock).'</div>
                </td>';
          echo '<td>₹'.number_format($subtotal,2).'</td>';
          echo '<td><a href="cart.php?remove='.$p['id'].'" class="btn btn-sm btn-danger">Remove</a></td>';
          echo '</tr>';
      }

      // If items were removed during sanitization, redirect to refresh and reflect changes
      if (empty($_SESSION['cart'])) {
          echo '</tbody></table>';
          echo '<div class="alert alert-info">All items in your cart were unavailable and have been removed. <a href="products.php">Browse products</a></div>';
          echo '</form>';
          include 'footer.php';
          exit;
      }

      echo '<tr><td colspan="4" class="text-end"><strong>Total</strong></td><td colspan="2"><strong>₹'.number_format($total,2).'</strong></td></tr>';
      echo '</tbody></table>';

      echo '<div class="d-flex justify-content-between">';
      echo '<div><button type="submit" class="btn btn-primary">Update Cart</button> ';
      echo '<a href="cart.php?clear=1" class="btn btn-outline-danger" onclick="return confirm(\'Clear the entire cart?\')">Clear Cart</a></div>';
      echo '<div><a href="checkout.php" class="btn btn-success">Proceed to Checkout</a></div>';
      echo '</div>';

      echo '</form>';
  }
  ?>
</div>
<?php include 'footer.php'; ?>
