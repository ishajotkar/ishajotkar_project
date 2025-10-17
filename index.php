<?php include 'header.php'; ?>
<div class="hero" style="background-image:url('assets/images/hero_banner.jpg'); background-size:cover; background-position:center; height:420px;">
  <div class="container">
    <h1 class="display-5">Your One-Stop Hardware Destination</h1>
    <p class="lead">Lighting, Tools, Wiring, Paints & More — All Under One Roof</p>
    <a href="products.php" class="btn btn-warning btn-lg">Explore Products</a>
  </div>
</div>


<div class="container mt-4">
  <h3>Featured Products</h3>
  <div class="row">
  <?php
  $stmt = $mysqli->prepare('SELECT id,name,price,image FROM products ORDER BY id ASC LIMIT 3');
  $stmt->execute();
  $res = $stmt->get_result();
  while($p = $res->fetch_assoc()){ ?>
    <div class="col-md-4 mt-3">
      <div class="card">
        <img src="<?php echo htmlspecialchars($p['image']); ?>" class="card-img-top">
        <div class="card-body">
          <h5 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h5>
          <p class="card-text"><strong>₹<?php echo number_format($p['price'],2); ?></strong></p>
          <a href="product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">View</a>
          <a href="add_to_cart.php?id=<?php echo $p['id']; ?>&qty=1" class="btn btn-sm btn-warning">Add to Cart</a>
        </div>
      </div>
    </div>
  <?php } ?>
  </div>
</div>

<div class="mt-4">
  <h4>Brands We Sell</h4>
  <div class="d-flex gap-3 align-items-center flex-wrap">
    <img src="assets/images/brands/finolex.png" style="height:70px;">
    <img src="assets/images/brands/havells.png" style="height:70px;">
    <img src="assets/images/brands/crompton.png" style="height:70px;">
    <img src="assets/images/brands/anchor.png" style="height:70px;">
    <img src="assets/images/brands/alemac.png" style="height:70px;">
    <img src="assets/images/brands/godrej.png" style="height:70px;">
    <img src="assets/images/brands/voltas.png" style="height:70px;">
    <img src="assets/images/brands/everready.png" style="height:70px;">
  </div>
</div>

<div class="mt-5">
  <h4>What Our Customers Say</h4>
  <div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="3000">
    <div class="carousel-inner">
      <?php
      $tt = $mysqli->query("SELECT * FROM testimonials ORDER BY created_at DESC LIMIT 10");
      $first = true;
      while($t = $tt->fetch_assoc()){
        $active = $first ? 'active' : '';
        $first = false;
        ?>
        <div class="carousel-item <?php echo $active; ?>">
          <div class="card p-3 shadow-sm">
            <div class="card-body text-center">
              <p class="mb-1"><em>"<?php echo htmlspecialchars($t['quote']); ?>"</em></p>
              <div class="mb-2">
                <?php 
                $stars = isset($t['stars']) ? (int)$t['stars'] : 5;
                for($i=0;$i<$stars;$i++) echo "⭐";
                ?>
              </div>
              <small>- <?php echo htmlspecialchars($t['name']); ?> (<?php echo htmlspecialchars($t['product'] ?? ''); ?>)</small>
            </div>
          </div>
        </div>
      <?php } ?>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
