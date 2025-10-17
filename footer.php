<?php
// footer.php
// Make sure this file ends the main container opened in header.php / page templates
?>
</div> <!-- /.container (from page) -->

<footer class="bg-dark text-light mt-5 py-5">
  <div class="container">
    <div class="row align-items-start">
      <!-- Contact column -->
      <div class="col-md-6 mb-3">
        <h5 class="mb-3">Contact Us</h5>
        <p class="mb-1"><strong>Phone:</strong> <a href="tel:+917208668566" class="text-decoration-underline text-light">+91-720-866-8566</a></p>
        <p class="mb-1"><strong>WhatsApp:</strong> <a href="https://wa.me/917208668566?text=Hi%2C%20I%20want%20to%20order" target="_blank" class="text-decoration-underline text-light">Chat with us</a></p>
        <p class="mb-1"><strong>Email:</strong> <a href="mailto:slalita540@gmail.com" class="text-decoration-underline text-light">slalita540@gmail.com</a></p>
        <p class="mb-0"><strong>Address:</strong><br>Modern Lights Hardware Store,<br>Shop No. 2, G Mendoza Chawl, Kanjur Village Road, Bhandhup(E), Mumbai, Kanjurmarg - 400078</p>
      </div>

      <!-- Quick links (optional minimal) -->
      <div class="col-md-3 mb-3">
        <h5 class="mb-3">Quick Links</h5>
        <ul class="list-unstyled">
          <li><a href="products.php" class="text-light">Products</a></li>
          <li><a href="categories.php" class="text-light">Categories</a></li>
          <li><a href="gallery.php" class="text-light">Gallery</a></li>
        </ul>
      </div>

      <!-- Hours / small note -->
      <div class="col-md-3 mb-3">
        <h5 class="mb-3">Opening Hours</h5>
        <p class="mb-1">Tue-Sun: 9:00–20:00</p>
        <p class="mb-0">Mon: 10:00–13:00</p>
      </div>
    </div>

    <hr class="border-light">

    <div class="d-flex justify-content-between align-items-center">
      <small class="text-muted">© <?php echo date('Y'); ?> Modern Lights. All rights reserved.</small>
      <div>
        <a href="privacy.php" class="text-muted me-3">Privacy</a>
        <a href="terms.php" class="text-muted">Terms</a>
      </div>
    </div>
  </div>
</footer>

<!-- Floating action buttons — PLACE AFTER footer so they're not clipped by footer styles -->
<style>
/* WhatsApp floating button (bottom) */
.mobile-wa {
  position: fixed;
  right: 12px;
  bottom: 12px;
  z-index: 9999;
}

/* FAQ floating button (above WhatsApp) */
.faq-float {
  position: fixed;
  right: 12px;
  bottom: 84px;         /* sits above WhatsApp; adjust if you add more floats */
  z-index: 10050;       /* higher than footer and whatsapp */
  background: #0d6efd;
  color: #fff;
  border: none;
  padding: 10px 14px;
  border-radius: 10px;
  box-shadow: 0 6px 14px rgba(0,0,0,.2);
  cursor: pointer;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

/* icon sizing if using an <svg> or <i> */
.faq-float .icon { font-size: 18px; }

/* small screens: give more room for mobile UI */
@media (max-width: 480px) {
  .faq-float { bottom: 100px; }
  .mobile-wa { bottom: 12px; right: 12px; }
}
</style>

<!-- WhatsApp button -->
<div class="mobile-wa">
  <a class="btn btn-success" href="https://wa.me/917208668566?text=Hi%2C%20I%20want%20to%20order" target="_blank" rel="noopener">
    WhatsApp Order
  </a>
</div>

<!-- FAQ floating button -->
<button id="faqBtn" class="faq-float" aria-label="FAQ">
  <!-- You can change to an icon if you load bootstrap icons or fontawesome -->
  <span class="icon">❓</span> <span>FAQ</span>
</button>

<script>
  // FAQ button behaviour — open faq page
  document.getElementById('faqBtn').addEventListener('click', function () {
    // if you prefer a modal, implement modal and open it here instead of redirect
    window.location.href = 'faq.php';
  });
</script>

<!-- Bootstrap JS (already used in project) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
