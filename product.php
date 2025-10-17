<?php include 'header.php'; ?>
<div class="container">
<?php
$id = isset($_GET['id'])?intval($_GET['id']):0;
$stmt = $mysqli->prepare('SELECT * FROM products WHERE id=? LIMIT 1');
$stmt->bind_param('i',$id);
$stmt->execute();
$res = $stmt->get_result();
if($res->num_rows){
  $p = $res->fetch_assoc();
  ?>
  <div class="row">
    <div class="col-md-5"><img src="<?php echo htmlspecialchars($p['image']); ?>" class="img-fluid"></div>
    <div class="col-md-7">
      <h2><?php echo htmlspecialchars($p['name']); ?></h2>
      <h4>₹<?php echo number_format($p['price'],2); ?></h4>
      <p><?php echo nl2br(htmlspecialchars($p['description'])); ?></p>
      <p>Stock: <?php echo intval($p['stock']); ?></p>
      <form action="add_to_cart.php" method="get" class="d-flex gap-2">
        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
        <input type="number" name="qty" value="1" min="1" max="<?php echo intval($p['stock']); ?>" class="form-control" style="width:120px;">
        <button class="btn btn-warning">Add to Cart</button>
      </form>
    </div>
  </div>
  <?php
} else {
  echo '<p>Product not found</p>';
}
?>
</div>
<?php include 'footer.php'; ?>
