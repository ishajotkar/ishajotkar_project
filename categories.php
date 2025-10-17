<?php include 'header.php'; ?>
<div class="container">
  <h2>Product Categories</h2>
  <div class="row">
    <div class="col-md-3">
      <h5>Electrical</h5>
      <ul class="list-unstyled">
        <li><a href="products.php?q=Electrical">Wires & Cables</a></li>
        <li><a href="products.php?q=Electrical">Switches & Sockets</a></li>
        <li><a href="products.php?q=Electrical">Lighting</a></li>
      </ul>
    </div>
    <div class="col-md-3">
      <h5>Plumbing</h5>
      <ul class="list-unstyled"><li><a href="products.php?q=Plumbing">Pipes & Fittings</a></li><li><a href="products.php?q=Plumbing">Valves</a></li></ul>
    </div>
    <div class="col-md-3">
      <h5>Paints</h5>
      <ul class="list-unstyled"><li><a href="products.php?q=Paints">Interior</a></li><li><a href="products.php?q=Paints">Exterior</a></li></ul>
    </div>
    <div class="col-md-3">
      <h5>Gardening & Tools</h5>
      <ul class="list-unstyled"><li><a href="products.php?q=Gardening">Garden Tools</a></li><li><a href="products.php?q=Tools">Screws & Drivers</a></li></ul>
    </div>
  </div>

  <h3 class="mt-4">Best Selling Items</h3>
  <div class="row">
    <?php
      $stmt = $mysqli->prepare('SELECT id,name,price,image,stock FROM products ORDER BY id ASC LIMIT 6');
      $stmt->execute();
      $res = $stmt->get_result();
      while($p=$res->fetch_assoc()){
        $label='';
        if($p['stock']<=5) $label='<span class="badge bg-danger">Low Stock</span>';
        elseif($p['stock']>50) $label='<span class="badge bg-success">New Arrival</span>';
        echo '<div class="col-md-4 mt-3"><div class="card"><img src="'.htmlspecialchars($p['image']).'" class="card-img-top"><div class="card-body"><h6>'.htmlspecialchars($p['name']).' '.$label.'</h6><p><strong>₹'.number_format($p['price'],2).'</strong></p><a href="product.php?id='.$p['id'].'" class="btn btn-sm btn-primary">View</a></div></div></div>';
      }
    ?>
  </div>

  <div class="mt-4">
    <a class="btn btn-outline-secondary" href="assets/price_list (2).pdf" download>Download Full Price List (PDF)</a>
  </div>
</div>
<?php include 'footer.php'; ?>
