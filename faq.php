<?php
// faq.php
if (session_status() == PHP_SESSION_NONE) session_start();
include 'config.php';
include 'header.php';

// ---- FAQ items: edit/add questions below ----
// Each item: ['q' => 'Question text', 'a' => 'Answer HTML (can include <br>, <a>, etc.)']
$faqs = [
  [
    'q' => 'What are your delivery times?',
    'a' => 'We typically deliver within <strong>2–5 business days</strong> for in-stock items within the city. For out-of-stock or bulky items delivery may take longer — we will notify you at time of order.'
  ],
  [
    'q' => 'What payment methods do you accept?',
    'a' => 'We accept <strong>Cash on Delivery (COD)</strong>, UPI payments, and card/online payments (if enabled). For bulk/contractor orders we can accept bank transfers on request.'
  ],
  [
    'q' => 'How do returns and refunds work?',
    'a' => 'We accept returns for damaged/incorrect items within <strong>48 hours</strong> of delivery. Please contact us with photos of the product and packing. Refunds are processed after verification and usually take 3–7 business days to reflect in your account.'
  ],
  [
    'q' => 'Do you provide GST invoices?',
    'a' => 'Yes. If you need a GST invoice, please mention your GSTIN and business name during checkout or contact us immediately after placing the order.'
  ],
  [
    'q' => 'Do you offer bulk/contractor pricing?',
    'a' => 'Yes — we offer bulk pricing and delivery for contractors and regular customers. Visit the <a href="bulk_orders.php">Bulk Orders</a> page or call/WhatsApp us with your requirement for a custom quote.'
  ],
  [
    'q' => 'What if the product is out of stock?',
    'a' => 'If an item is out of stock we will show the status on the product page. You can request a restock alert using the contact form, or call/WhatsApp us and we will check availability and expected restock date.'
  ],
  [
    'q' => 'Do you provide installation or site visits?',
    'a' => 'For certain products (ACs, large electrical installations, etc.) we can arrange installation via a partner. Contact us with details and we will provide a quote.'
  ],
  [
    'q' => 'Can I request a custom or special-order item?',
    'a' => 'Yes. Use the <a href="contact.php">Contact</a> or <a href="submit_enquiry.php">Enquiry</a> form with product details and we\'ll check availability and lead time.'
  ],
  [
    'q' => 'Where is the store located?',
    'a' => 'You can find our location and directions on the <a href="contact.php">Contact Us</a> page. We are open Mon–Sat 9:00–20:00 and Sun 10:00–16:00 (hours may change on public holidays).'
  ],
];

// You can also add more FAQ items above or make this pull from DB if you want.
?>

<div class="container mt-4">
  <h1>Frequently Asked Questions</h1>
  <p class="text-muted">Quick answers to common questions. Click a question to expand the answer.</p>

  <div class="accordion" id="faqAccordion">
    <?php foreach ($faqs as $i => $item): 
      $id = 'faqItem' . ($i+1);
      $heading = 'heading' . ($i+1);
      $show = ($i === 0) ? 'show' : '';
    ?>
      <div class="accordion-item">
        <h2 class="accordion-header" id="<?php echo $heading; ?>">
          <button class="accordion-button <?php echo $i===0 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $id; ?>" aria-expanded="<?php echo $i===0 ? 'true' : 'false'; ?>" aria-controls="<?php echo $id; ?>">
            <?php echo htmlspecialchars($item['q']); ?>
          </button>
        </h2>
        <div id="<?php echo $id; ?>" class="accordion-collapse collapse <?php echo $show; ?>" aria-labelledby="<?php echo $heading; ?>" data-bs-parent="#faqAccordion">
          <div class="accordion-body">
            <?php echo $item['a']; /* already HTML-friendly */ ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <hr>
  <h5>Still have a question?</h5>
  <p>If you can't find the answer above, use our <a href="contact.php">Contact</a> page, submit an enquiry or message us on WhatsApp — we reply quickly.</p>
</div>

<?php include 'footer.php'; ?>
