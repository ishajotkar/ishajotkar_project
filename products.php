<?php include 'header.php'; ?>
<div class="container">
  <h2>Products</h2>
  <div class="row">
  <?php
  $q = isset($_GET['q']) ? '%'.$mysqli->real_escape_string($_GET['q']).'%' : '%';
  $stmt = $mysqli->prepare('SELECT id,name,price,image,stock FROM products WHERE name LIKE ? OR category LIKE ? ORDER BY id DESC');
  $stmt->bind_param('ss',$q,$q);
  $stmt->execute();
  $res = $stmt->get_result();
  while($p = $res->fetch_assoc()){
    $label = '';
    if($p['stock']<=5) $label = '<span class="badge bg-danger">Low Stock</span>';
    elseif(stripos($p['name'],'LED')!==false) $label = '<span class="badge bg-warning">Seasonal: LED</span>';
    echo '<div class="col-md-3 mt-3"><div class="card"><img src="'.htmlspecialchars($p['image']).'" class="card-img-top"><div class="card-body"><h6>'.htmlspecialchars($p['name']).' '.$label.'</h6><p class="mb-1"><strong>₹'.number_format($p['price'],2).'</strong></p><a href="product.php?id='.$p['id'].'" class="btn btn-sm btn-primary">View</a> <a href="add_to_cart.php?id='.$p['id'].'&qty=1" class="btn btn-sm btn-warning">Add</a></div></div></div>';
  }
  ?>
  </div>
</div>
<?php include 'footer.php'; ?>
