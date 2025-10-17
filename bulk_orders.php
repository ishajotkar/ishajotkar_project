<?php include 'header.php'; ?>
<div class="container">
  <h2>Bulk Orders & Contractors</h2>
  <p>We offer delivery and flexible quantities for contractors and regular clients. Fill the form below for a custom quote.</p>
  <form action="submit_enquiry.php" method="post">
    <input name="name" class="form-control mb-2" placeholder="Company / Name" required>
    <input name="phone" class="form-control mb-2" placeholder="Phone" required>
    <textarea name="message" class="form-control mb-2" placeholder="Tell us your requirements (quantities, delivery location, timeline)"></textarea>
    <button class="btn btn-primary">Request Bulk Quote</button>
  </form>
  <p class="mt-2">Click: <a class="btn btn-success" href="https://api.whatsapp.com/send?phone=918104028076&text=Hi%20I%20need%20a%20bulk%20quote" target="_blank">WhatsApp for Bulk Quote</a></p>
</div>
<?php include 'footer.php'; ?>
