<?php
// order_success.php
if (session_status() == PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config.php';
include 'header.php';

// money helper (USD)
function money($v){ return '₹' . number_format((float)$v, 2); }

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$session_id = isset($_GET['session_id']) ? trim($_GET['session_id']) : null;

// If neither provided, show warning
if (!$id && !$session_id) {
    echo '<div class="container"><div class="alert alert-warning">Order id or session missing.</div></div>';
    include 'footer.php';
    exit;
}

// If session_id provided but not order id, try to find order by stripe_session_id
if (!$id && $session_id) {
    $stmt = $mysqli->prepare("SELECT id FROM orders WHERE stripe_session_id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $session_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if ($res) $id = (int)$res['id'];
        $stmt->close();
    }
}

// If still no id, we'll attempt to resolve via Stripe metadata later (below)
$order = null;
if ($id) {
    $stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// If we have a session_id but no order yet, try to retrieve session->metadata.app_order_id
$payment_verified_msg = '';
if ($session_id && !$order) {
    // Ensure Stripe library is present
    if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
        echo '<div class="container"><div class="alert alert-danger">Server misconfigured: missing vendor/autoload.php</div></div>';
        include 'footer.php';
        exit;
    }
    require_once __DIR__ . '/vendor/autoload.php';
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

    try {
        $session = \Stripe\Checkout\Session::retrieve($session_id, ['expand' => ['payment_intent']]);
        $app_order_id = $session->metadata->app_order_id ?? null;

        if ($app_order_id) {
            $app_order_id = (int)$app_order_id;
            $stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $app_order_id);
                $stmt->execute();
                $order = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }
            // If we found the order, ensure stripe_session_id is saved for future lookups
            if ($order) {
                $u = $mysqli->prepare("UPDATE orders SET stripe_session_id = ? WHERE id = ? AND (stripe_session_id IS NULL OR stripe_session_id = '')");
                if ($u) {
                    $u->bind_param('si', $session_id, $app_order_id);
                    $u->execute();
                    $u->close();
                }
                $id = $app_order_id;
            }
        }
    } catch (\Exception $e) {
        // proceed silently but show a message later if no order
        $payment_verified_msg = '<div class="alert alert-warning">Could not retrieve Stripe session: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// If still no order and we have an id, try loading it now (in case order was created earlier)
if (!$order && $id) {
    $stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Final fallback: if still no order, show not found
if (!$order) {
    echo '<div class="container"><div class="alert alert-danger">Order not found.</div></div>';
    include 'footer.php';
    exit;
}

// At this point we have an $order row. If session_id is not set, try to use order->stripe_session_id
if (!$session_id && !empty($order['stripe_session_id'])) {
    $session_id = $order['stripe_session_id'];
}

// If we have a session_id, verify payment status with Stripe and update DB to paid if necessary
if ($session_id) {
    if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
        $payment_verified_msg = '<div class="alert alert-warning">Stripe verification not available (missing SDK).</div>';
    } else {
        require_once __DIR__ . '/vendor/autoload.php';
        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

        try {
            $session = \Stripe\Checkout\Session::retrieve($session_id, ['expand' => ['payment_intent']]);
            $payment_status = $session->payment_status ?? ($session->payment_intent->status ?? null);

            // If paid, update order record (mark paid)
            if ($payment_status === 'paid' || ($session->payment_intent && $session->payment_intent->status === 'succeeded')) {
                $stmt = $mysqli->prepare("UPDATE orders SET payment_status = 'paid', status = 'paid', stripe_payment_intent_id = ?, stripe_session_id = ? WHERE id = ?");
                if ($stmt) {
                    $pi = $session->payment_intent ?? '';
                    $stmt->bind_param('ssi', $pi, $session_id, $order['id']);
                    $stmt->execute();
                    $stmt->close();
                }
                $payment_verified_msg = '<div class="alert alert-success">Payment confirmed via Stripe.</div>';

                // reload order
                $stmt2 = $mysqli->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
                if ($stmt2) {
                    $stmt2->bind_param('i', $order['id']);
                    $stmt2->execute();
                    $order = $stmt2->get_result()->fetch_assoc();
                    $stmt2->close();
                }
            } else {
                $payment_verified_msg = '<div class="alert alert-info">Payment pending or not captured yet. We will update after confirmation.</div>';
            }
        } catch (\Exception $e) {
            $payment_verified_msg = '<div class="alert alert-warning">Could not verify payment with Stripe: '.htmlspecialchars($e->getMessage()).'</div>';
        }
    }
}

// Fetch items for display
$it = $mysqli->prepare("SELECT oi.*, p.name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
$it->bind_param('i', $order['id']);
$it->execute();
$items = $it->get_result();
?>

<div class="container my-4">
  <div class="alert alert-success">
    <h4>Order placed successfully!</h4>
    <p>Order number: <strong>#<?php echo (int)$order['id']; ?></strong></p>
    <p>Payment method: <strong><?php echo htmlspecialchars($order['payment_method'] ?? 'COD'); ?></strong></p>
    <?php
      if (!empty($order['payment_status'])) {
        echo '<p>Payment status: <strong>'.htmlspecialchars($order['payment_status']).'</strong></p>';
      }
      echo $payment_verified_msg;
    ?>
    <p>We have sent your order details to the shop. Thank you!</p>
  </div>

  <h5>Order details</h5>
  <ul class="list-group mb-3">
    <?php
    // We'll also collect items into an array for the invoice JS via JSON
    $invoice_items = [];
    while ($row = $items->fetch_assoc()) {
        $qty = (int)($row['qty'] ?? $row['quantity'] ?? 1);
        $pname = $row['name'] ?? 'Product';
        $unit_price = (float)($row['price'] ?? 0.0);
        $line_total = $unit_price * $qty;
        echo '<li class="list-group-item d-flex justify-content-between align-items-center">'
             .htmlspecialchars($pname).' <small class="text-muted">x '.intval($qty).'</small>'
             .'<span>'.money($line_total).'</span></li>';

        $invoice_items[] = [
          'name' => $pname,
          'qty' => $qty,
          'unit_price' => number_format($unit_price, 2, '.', ''),
          'line_total' => number_format($line_total, 2, '.', '')
        ];
    }
    ?>
    <li class="list-group-item d-flex justify-content-between"><strong>Total</strong><strong><?php echo money($order['total']); ?></strong></li>
  </ul>

  <p><strong>Delivery address:</strong><br><?php
    $addr = $order['address_text'] ?? ($order['address'] ?? '');
    echo nl2br(htmlspecialchars($addr));
  ?></p>

  <p class="mt-3">
    <a href="index.php" class="btn btn-primary">Continue shopping</a>
    <a href="my_orders.php" class="btn btn-outline-secondary">View my orders</a>

    <!-- Download Invoice button (jsPDF will create a client-side PDF) -->
    <button id="downloadInvoiceBtn" class="btn btn-outline-success ms-2">Download Invoice (PDF)</button>
  </p>
</div>

<!-- jsPDF (client-side PDF generation) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
(function(){
  const invoiceBtn = document.getElementById('downloadInvoiceBtn');
  if (!invoiceBtn) return;

  // Prepare order data for the client-side PDF generator
  const orderData = {
    id: <?php echo (int)$order['id']; ?>,
    name: <?php echo json_encode($order['name'] ?? ''); ?>,
    address: <?php echo json_encode($addr); ?>,
    total: <?php echo json_encode(number_format($order['total'],2,'.','')); ?>,
    payment_method: <?php echo json_encode($order['payment_method'] ?? ''); ?>,
    payment_status: <?php echo json_encode($order['payment_status'] ?? ''); ?>,
    items: <?php echo json_encode($invoice_items); ?>
  };

  invoiceBtn.addEventListener('click', function(){
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ unit: 'pt', format: 'a4' });

    const left = 40;
    let y = 40;

    doc.setFontSize(18);
    doc.text('Modern Lights — Invoice', left, y);
    y += 28;

    doc.setFontSize(11);
    doc.text(`Order #${orderData.id}`, left, y); y += 16;
    doc.text(`Name: ${orderData.name}`, left, y); y += 16;

    doc.text('Address:', left, y); y += 14;
    const addrLines = doc.splitTextToSize(orderData.address || '', 500);
    doc.text(addrLines, left, y);
    y += (addrLines.length * 14) + 8;

    doc.text(`Payment method: ${orderData.payment_method}`, left, y); y += 14;
    doc.text(`Payment status: ${orderData.payment_status}`, left, y); y += 20;

    // Table header
    doc.setFontSize(12);
    doc.text('Item', left, y);
    doc.text('Qty', left + 300, y);
    doc.text('Unit', left + 350, y);
    doc.text('Line', left + 430, y);
    y += 10;
    doc.setLineWidth(0.5); doc.line(left, y, left + 510, y);
    y += 12;

    doc.setFontSize(11);
    orderData.items.forEach(it => {
      const itemNameLines = doc.splitTextToSize(it.name, 280);
      doc.text(itemNameLines, left, y);
      doc.text(String(it.qty), left + 300, y);
      doc.text(String(parseFloat(it.unit_price).toFixed(2)), left + 350, y);
      doc.text(String(parseFloat(it.line_total).toFixed(2)), left + 430, y);
      y += (itemNameLines.length * 14) + 6;
      // if nearing page bottom, add new page
      if (y > 720) { doc.addPage(); y = 40; }
    });

    y += 12;
    doc.setLineWidth(0.5); doc.line(left, y, left + 510, y);
    y += 18;
    doc.setFontSize(13);
    doc.text(`Total: $${orderData.total}`, left + 350, y);

    // Footer / thank you
    doc.setFontSize(10);
    doc.text('Thank you for your order! If you have any questions contact info@modernlights.local', left, 780);

    doc.save('invoice_order_' + orderData.id + '.pdf');
  });
})();
</script>

<?php
// Confetti burst when payment is paid — slower, prettier version
if (!empty($order['payment_status']) && strtolower($order['payment_status']) === 'paid'):
?>
<script>
(function slowConfetti(){
  const colors = ['#4caf50','#ffca28','#ef5350','#2196f3','#9c27b0'];
  const count = 80;
  const containerHeight = window.innerHeight;
  const spawnLeftPadding = 6; // percent
  const spawnRightPadding = 86; // percent range width (so left is spawnLeftPadding..spawnLeftPadding+spawnRightPadding)

  for (let i = 0; i < count; i++) {
    // small stagger delay so pieces fall over time
    const delay = Math.random() * 800; // up to 0.8s
    setTimeout(() => {
      const el = document.createElement('div');
      el.style.position = 'fixed';
      el.style.zIndex = 99999;
      el.style.left = (spawnLeftPadding + Math.random() * spawnRightPadding) + '%';
      el.style.top = '-30px';
      const size = 8 + Math.random() * 18;               // slightly larger pieces
      el.style.width = size + 'px';
      el.style.height = (size * (0.55 + Math.random()*0.9)) + 'px'; // some rectangular confetti
      el.style.background = colors[Math.floor(Math.random() * colors.length)];
      el.style.borderRadius = (Math.random()*40) + '%';
      el.style.opacity = 0.95;
      el.style.pointerEvents = 'none';
      el.style.transform = `rotate(${Math.random()*360}deg)`;
      document.body.appendChild(el);

      // slower fall: 3000 - 5000 ms, with slight horizontal drift and rotation
      const fallDuration = 3000 + Math.random() * 2000;
      const horizontalShift = (Math.random() - 0.5) * 200; // px left/right drift
      const rotateDeg = (Math.random() < 0.5 ? -1 : 1) * (180 + Math.random()*720);

      el.animate([
        { transform: el.style.transform + ' translateX(0px) translateY(0px)', opacity: 1 },
        { transform: `rotate(${rotateDeg}deg) translateX(${horizontalShift}px) translateY(${containerHeight * 0.85}px)`, opacity: 0.95 }
      ], {
        duration: fallDuration,
        easing: 'cubic-bezier(.15,.6,.25,1)', // gentler easing
        delay: 0,
        fill: 'forwards'
      });

      // slowly fade out near the end
      setTimeout(() => {
        el.animate([{ opacity: 0.95 }, { opacity: 0 }], { duration: 800, easing: 'linear', fill: 'forwards' });
      }, fallDuration - 700);

      // cleanup after animation completes (+small buffer)
      setTimeout(() => el.remove(), fallDuration + 1000);
    }, delay);
  }
})();
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>
