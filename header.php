<?php
// header.php - include this at top of pages
if (session_status() == PHP_SESSION_NONE) session_start();
include_once __DIR__ . '/config.php';

// ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    } catch (Exception $e) {
        // fallback
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(16));
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Modern Lights - Hardware Store</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="<?php echo BASE_URL; ?>/index.php">
      <img src="<?php echo BASE_URL; ?>/assets/images/banner.png" style="height:44px; width:auto; margin-right:10px;" alt="logo">
      <div>
        <div style="font-weight:700;color:#fff;">Modern Lights</div>
        <div style="font-size:12px;color:#f8f9fa;">Shine Brighter</div>
        <div style="font-size:12px;color:#f8f9fa;">Open: Tue-Sun 9:00-20:00 | Mon: 10:00-16:00</div>
      </div>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbars" aria-controls="navbars" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbars">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/index.php">Home</a></li>
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/products.php">Products</a></li>
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/categories.php">Categories</a></li>
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/gallery.php">Gallery</a></li>
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/job.php">Jobs</a></li>
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/bulk_orders.php">Bulk Orders</a></li>
  <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/admin/login.php">Admin</a></li>
        <?php if(isset($_SESSION['user_id'])): ?>
          <li class="nav-item">
            <a class="nav-link" href="my_orders.php">My Orders</a>
          </li>
        <?php endif; ?>
      </ul>

      <form class="d-flex" action="<?php echo BASE_URL; ?>/products.php" method="get">
        <input class="form-control me-2" type="search" name="q" placeholder="Search tools, wires, paints..." aria-label="Search">
        <button class="btn btn-light" type="submit">Search</button>
      </form>

<?php if (isset($_SESSION['user_id'])): ?>
  <div class="ms-3 me-3 text-light">
    Hi, <?php echo htmlspecialchars($_SESSION['user_username']); ?> |
    <a href="<?php echo BASE_URL; ?>/user_logout.php" class="text-light">Logout</a>
  </div>
<?php else: ?>
  <a href="<?php echo BASE_URL; ?>/user_login.php" class="btn btn-outline-light ms-3">Login</a>
  <a href="<?php echo BASE_URL; ?>/user_register.php" class="btn btn-outline-light ms-2">Register</a>
<?php endif; ?>

<a class="btn btn-warning ms-3" href="<?php echo BASE_URL; ?>/cart.php">
  Cart <span class="badge bg-dark"><?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?></span>
</a>

    </div>
  </div>
</nav>

<?php
// Show active banner (if any)
if (isset($mysqli)) {
    $b = $mysqli->query("SELECT * FROM banners WHERE active=1 ORDER BY id DESC LIMIT 1");
    if ($b && $b->num_rows) {
        $bb = $b->fetch_assoc();
        echo '<div class="container mt-3"><div class="alert alert-danger text-center"><strong>'
             . htmlspecialchars($bb['title'])
             . '</strong> - '
             . htmlspecialchars($bb['message'])
             . '</div></div>';
    }
}
?>

<div class="container mt-4">
<!-- page content starts here (closed in footer.php) -->
