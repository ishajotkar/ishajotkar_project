<?php
// checkout.php (Stripe-ready - INR display)
// Requires: config.php defines STRIPE_PUBLISHABLE_KEY and STRIPE_SECRET_KEY
if (session_status() == PHP_SESSION_NONE) session_start();
include 'config.php';

// Require login to view checkout
if (!isset($_SESSION['user_id'])) {
    $_SESSION['after_login_redirect'] = $_SERVER['REQUEST_URI'];
    header('Location: user_login.php');
    exit;
}

// Ensure cart exists
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

include 'header.php';
?>
<div class="container mt-4">
  <h3>Checkout</h3>

  <?php
  // Recompute a trusted total strictly from session cart and fresh DB prices
  $total = 0.0;
  echo '<div class="row">';
  echo '<div class="col-md-8">';
  echo '<ul class="list-group mb-3">';

  // Use deterministic order from session keys
  $cart_ids = array_keys($_SESSION['cart']);
  foreach ($cart_ids as $pid) {
      $pid = (int)$pid;
      $qty = isset($_SESSION['cart'][$pid]) ? (int)$_SESSION['cart'][$pid] : 0;
      if ($qty <= 0) {
          // ensure no stale zero entries
          unset($_SESSION['cart'][$pid]);
          continue;
      }

      // fetch latest DB price & stock & name
      $productStmt = $mysqli->prepare("SELECT id, name, price, stock FROM products WHERE id = ? LIMIT 1");
      if (!$productStmt) {
          // DB problem — skip item defensively
          continue;
      }
      $productStmt->bind_param('i', $pid);
      $productStmt->execute();
      $res = $productStmt->get_result();
      $p = $res->fetch_assoc();
      $productStmt->close();

      if (!$p) {
          // product deleted or missing -> remove from session cart
          unset($_SESSION['cart'][$pid]);
          continue;
      }

      // if stock is 0 -> remove and continue
      $stock = (int)($p['stock'] ?? 0);
      if ($stock <= 0) {
          unset($_SESSION['cart'][$pid]);
          continue;
      }

      // clamp quantity to stock and keep session consistent
      if ($qty > $stock) {
          $qty = $stock;
          $_SESSION['cart'][$pid] = $stock;
      }

      // compute line and add to total (price is stored in DB as decimal)
      $line = (float)$p['price'] * $qty;
      $total += $line;

      $product_name = htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');
      echo '<li class="list-group-item d-flex justify-content-between align-items-center">'
         . $product_name . ' <small class="text-muted">x '. intval($qty) .'</small>'
         .'<span>₹'.number_format($line,2).'</span></li>';
  }

  // Show total (INR)
  echo '<li class="list-group-item d-flex justify-content-between"><strong>Total</strong><strong>₹'.number_format($total,2).'</strong></li>';
  echo '</ul>';
  echo '</div>'; // col-md-8
  ?>

  <div class="col-md-4">
    <div class="card p-3">
      <h5>Delivery details</h5>

      <form id="checkoutForm" method="post" action="place_order.php" enctype="multipart/form-data" novalidate>
        <div class="mb-2">
          <label class="form-label">Full name</label>
          <input name="name" class="form-control" required value="<?php echo isset($_SESSION['user_username'])?htmlspecialchars($_SESSION['user_username'], ENT_QUOTES, 'UTF-8'):''; ?>">
        </div>

        <div class="mb-2">
          <label class="form-label">Phone</label>
          <input name="phone" class="form-control" required pattern="[0-9+ ]{6,20}">
        </div>

        <div class="mb-2">
          <label class="form-label">Delivery address</label>
          <textarea name="address_text" class="form-control" rows="3" required></textarea>
        </div>

        <div class="mb-2">
          <label class="form-label">Payment method</label><br>
          <div class="form-check form-check-inline">
            <input class="form-check-input pm-radio" type="radio" name="payment_method" id="pm_cod" value="COD" checked>
            <label class="form-check-label" for="pm_cod">Cash on Delivery (COD)</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input pm-radio" type="radio" name="payment_method" id="pm_stripe" value="Stripe">
           <!-- <label class="form-check-label" for="pm_stripe">Pay Online (Card via Stripe - TEST)</label>-->
          </div>
          <div class="form-check form-check-inline">
             <input class="form-check-input pm-radio" type="radio" name="payment_method" id="pm_upi" value="UPI">
            <label class="form-check-label" for="pm_upi">Pay via UPI (Upload proof)</label>
          </div>
        </div>

        <!-- Use raw numeric value for the server (not formatted) -->
        <input type="hidden" name="total_amount" id="total_amount" value="<?php echo htmlspecialchars(number_format($total, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>">

        <div id="codBtnWrapper" class="mb-2">
          <!-- changed type from submit -> button so JS controls submission -->
          <button id="placeOrderBtn" class="btn btn-success w-100" type="button">Place order</button>
        </div>

        <div id="stripeNotice" style="display:none;" class="mb-2">
          <div class="alert alert-info small">
            You will be redirected to Stripe Checkout (test). Use card <strong>4242 4242 4242 4242</strong> for test payments.
          </div>
        </div>

        <div id="stripeLoading" style="display:none;" class="mb-2">
          <div class="alert alert-warning small">Contacting Stripe — please wait...</div>
        </div>

        <!-- Minimal UPI UI: keep same as you currently use in place_order -->
        <div class="mt-3">
          <h6>Pay via UPI / QR (manual)</h6>
          <p class="small text-muted">If you want to pay by UPI/QR, scan the QR with your UPI app and upload the screenshot as proof.</p>

          <div class="d-grid gap-2 mb-2">
            <button type="button" id="showUpiMobile" class="btn btn-outline-primary btn-sm">Show QR  & UPI details</button>
           <!-- <button type="button" id="showUpiDesktop" class="btn btn-outline-secondary btn-sm">Show QR & UPI details (desktop)</button>-->
          </div>

          <div id="upiBox" style="display:none;">
            <div class="card p-2 mb-2">
              <div class="text-center">
                <img src="<?php echo BASE_URL; ?>/assets/images/upi_qr.png" alt="UPI QR" style="max-width:220px;width:80%;height:auto;">
              </div>
              <div class="mt-2">
                <p class="mb-1"><strong>UPI ID:</strong> <span id="upiIdText">aryasharma2632@oksbi</span></p>
                <p class="mb-0 small text-muted">Scan the QR with your phone's UPI app and complete payment. Then upload your payment screenshot below and click <strong>Submit proof & place order</strong>.</p>
              </div>

              <div class="mt-3">
                <label class="form-label">Upload payment screenshot (required for UPI payments)</label>
                <input type="file" id="payment_proof" name="payment_proof" accept="image/*" class="form-control" />
                <div class="form-text small text-muted">PNG, JPG, or WebP. Max size depends on PHP upload limits.</div>
              </div>

              <div class="mt-2 text-end">
                <!--<button type="button" id="submitUpiProofBtn" class="btn btn-success btn-sm">Submit proof & place order</button>-->
              </div>
            </div>
          </div>
        </div>

        <input type="hidden" name="manual_payment" id="manual_payment" value="">

      </form>
    </div>
  </div>

  <div style="clear:both;"></div>
</div>

<?php include 'footer.php'; ?>

<!-- Stripe.js must be loaded first -->
<script src="https://js.stripe.com/v3/"></script>

<script>
(function(){
  // publishable key injected from server config.php
  const publishableKey = '<?php echo defined("STRIPE_PUBLISHABLE_KEY") ? STRIPE_PUBLISHABLE_KEY : ""; ?>';

  const form = document.getElementById('checkoutForm');
  const placeBtn = document.getElementById('placeOrderBtn');
  const codBtnWrapper = document.getElementById('codBtnWrapper');
  const stripeNotice = document.getElementById('stripeNotice');
  const stripeLoading = document.getElementById('stripeLoading');

  const showUpiMobile = document.getElementById('showUpiMobile');
  const showUpiDesktop = document.getElementById('showUpiDesktop');
  const upiBox = document.getElementById('upiBox');
  const submitUpiProofBtn = document.getElementById('submitUpiProofBtn');
  const manualPaymentInput = document.getElementById('manual_payment');
  const paymentProofInput = document.getElementById('payment_proof');

  if (!form || !placeBtn) {
    console.error('Checkout script: missing form or button.');
    return;
  }

  // show/hide UI based on radio
  function showUIForSelected() {
    const val = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (val === 'Stripe') {
      if (codBtnWrapper) codBtnWrapper.style.display = 'none';
      if (stripeNotice) stripeNotice.style.display = 'block';
    } else {
      if (codBtnWrapper) codBtnWrapper.style.display = 'block';
      if (stripeNotice) stripeNotice.style.display = 'none';
    }
  }
  document.querySelectorAll('.pm-radio').forEach(r => r.addEventListener('change', showUIForSelected));
  showUIForSelected();

  // Stripe flow (unchanged)
  async function createSessionAndRedirect() {
    if (!publishableKey) { alert('Stripe publishable key missing on server.'); return; }

    // basic validation
    const name = form.querySelector('[name="name"]').value.trim();
    const phone = form.querySelector('[name="phone"]').value.trim();
    const addr = form.querySelector('[name="address_text"]').value.trim();
    if (!name || !phone || !addr) { alert('Please fill name, phone and address.'); return; }

    if (stripeLoading) stripeLoading.style.display = 'block';
    if (codBtnWrapper) codBtnWrapper.style.display = 'none';
    if (stripeNotice) stripeNotice.style.display = 'none';

    try {
      const res = await fetch('create_stripe_session.php', {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin'
      });
      const text = await res.text();
      let data;
      try { data = JSON.parse(text); } catch(e) { throw new Error('Invalid server response: ' + text); }

      if (data.error) throw new Error(data.error);
      if (!data.id && !data.url) throw new Error('No session id or url returned from server.');

      if (typeof Stripe === 'undefined') throw new Error('Stripe.js not loaded.');
      const stripe = Stripe(publishableKey);

      // prefer redirectToCheckout if session id available
      if (data.id) {
        const result = await stripe.redirectToCheckout({ sessionId: data.id });
        if (result && result.error) throw new Error(result.error.message || 'Stripe redirect error');
      } else if (data.url) {
        window.location.href = data.url;
      }

    } catch (err) {
      console.error('Stripe flow error:', err);
      alert('Payment error: ' + (err.message || err));
      if (stripeLoading) stripeLoading.style.display = 'none';
      if (codBtnWrapper) codBtnWrapper.style.display = 'block';
      if (stripeNotice) stripeNotice.style.display = 'block';
    }
  }

  // main Place order button handler (keeps your COD/Stripe behavior)
  placeBtn.addEventListener('click', function(e){
    const method = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (method === 'Stripe') {
      e.preventDefault();
      createSessionAndRedirect();
      return false;
    }
    // else (COD/UPI manual) submit normally
    form.submit();
  }, true);

  // UPI buttons
  showUpiMobile.addEventListener('click', function(){
    upiBox.style.display = 'block';
    manualPaymentInput.value = 'upi';
    const codRadio = document.getElementById('pm_cod');
    if (codRadio) codRadio.checked = true;
    upiBox.scrollIntoView({behavior:'smooth', block:'center'});
  });

  showUpiDesktop.addEventListener('click', function(){
    upiBox.style.display = 'block';
    manualPaymentInput.value = 'upi';
    const codRadio = document.getElementById('pm_cod');
    if (codRadio) codRadio.checked = true;
    upiBox.scrollIntoView({behavior:'smooth', block:'center'});
  });

  // when user submits proof, validate and submit form (as COD + manual_payment=upi)
  submitUpiProofBtn.addEventListener('click', function(){
    if (!paymentProofInput || !paymentProofInput.files || paymentProofInput.files.length === 0) {
      alert('Please upload a screenshot / proof of your UPI payment before submitting.');
      return;
    }
    const f = paymentProofInput.files[0];
    const maxBytes = 6 * 1024 * 1024;
    if (f.size > maxBytes) {
      alert('Screenshot too large. Please upload a file under 6MB.');
      return;
    }
    manualPaymentInput.value = 'upi';
    const codRadio = document.getElementById('pm_cod');
    if (codRadio) codRadio.checked = true;
    form.submit();
  });

})();
</script>
