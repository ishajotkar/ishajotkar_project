<?php
session_start();
include __DIR__.'/../config.php';
if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; }
include __DIR__.'/../header.php';

// Add product - improved validation and duplicate check
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['add'])){
  $name = trim($_POST['name'] ?? '');
  $price = (float)($_POST['price'] ?? 0);
  $desc = trim($_POST['description'] ?? '');
  $img = trim($_POST['image'] ?? '');
  $cat = trim($_POST['category'] ?? '');
  $stock = intval($_POST['stock'] ?? 0);
  $sku = trim($_POST['sku'] ?? '');

  // Basic validation
  if ($name === '' || $price <= 0) {
      echo '<div class="alert alert-danger">Name and price are required and price must be > 0.</div>';
  } else {
      // Check duplicates: prefer SKU if provided
      $duplicate = false;
      if ($sku !== '') {
          $chk = $mysqli->prepare('SELECT id FROM products WHERE sku = ? LIMIT 1');
          if ($chk) {
              $chk->bind_param('s', $sku);
              $chk->execute();
              $chk->store_result();
              if ($chk->num_rows > 0) $duplicate = true;
              $chk->close();
          }
      }
      if (!$duplicate) {
          // fallback check by name
          $chk2 = $mysqli->prepare('SELECT id FROM products WHERE name = ? LIMIT 1');
          if ($chk2) {
              $chk2->bind_param('s', $name);
              $chk2->execute();
              $chk2->store_result();
              if ($chk2->num_rows > 0) $duplicate = true;
              $chk2->close();
          }
      }

      if ($duplicate) {
          echo '<div class="alert alert-warning">A product with the same SKU or name already exists. Please edit the existing product instead.</div>';
      } else {
          // Insert product safely
          $stmt = $mysqli->prepare('INSERT INTO products (name,price,description,image,category,stock,sku,created_at) VALUES (?,?,?,?,?,?,?,NOW())');
          if ($stmt) {
              $stmt->bind_param('sdsssiss', $name, $price, $desc, $img, $cat, $stock, $sku);
              if ($stmt->execute()) {
                  echo '<div class="alert alert-success">Product added</div>';
              } else {
                  echo '<div class="alert alert-danger">Insert failed: '.htmlspecialchars($stmt->error).'</div>';
              }
              $stmt->close();
          } else {
              echo '<div class="alert alert-danger">DB prepare failed: '.htmlspecialchars($mysqli->error).'</div>';
          }
      }
  }
}

// Fetch list
$res = $mysqli->query('SELECT * FROM products ORDER BY id DESC');
?>
<div class="container"><h2>Manage Products</h2>
<table class="table">
<tr><th>ID</th><th>Name</th><th>Price</th><th>Stock</th><th>SKU</th></tr>
<?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.$r['id'].'</td><td>'.htmlspecialchars($r['name']).'</td><td>₹'.number_format($r['price'],2).'</td><td>'.$r['stock'].'</td><td>'.htmlspecialchars($r['sku'] ?? '').'</td></tr>'; } ?>
</table>

<h3>Add Product</h3>
<form method="post">
<div class="mb-2"><input name="name" class="form-control" placeholder="Name" required></div>
<div class="mb-2"><input name="sku" class="form-control" placeholder="SKU (optional, unique if provided)"></div>
<div class="mb-2"><input name="price" class="form-control" placeholder="Price" required></div>
<div class="mb-2"><input name="image" class="form-control" placeholder="Image path e.g. assets/images/hero.jpg"></div>
<div class="mb-2"><input name="category" class="form-control" placeholder="Category"></div>
<div class="mb-2"><input name="stock" class="form-control" placeholder="Stock (integer)"></div>
<div class="mb-2"><textarea name="description" class="form-control" placeholder="Description"></textarea></div>
<button name="add" class="btn btn-primary">Add Product</button>
</form>
</div>
<?php include __DIR__.'/../footer.php'; ?>
