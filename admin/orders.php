<?php session_start(); include __DIR__.'/../config.php'; if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; } include __DIR__.'/../header.php';
$res = $mysqli->query('SELECT * FROM orders ORDER BY id DESC');
?>
<div class="container"><h2>Orders</h2>
<table class="table"><tr><th>Order ID</th><th>Name</th><th>Phone</th><th>Total</th><th>Status</th><th>Time</th></tr>
<?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.$r['id'].'</td><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['phone']).'</td><td>₹'.number_format($r['total'],2).'</td><td>'.htmlspecialchars($r['status']).'</td><td>'.$r['created_at'].'</td></tr>'; } ?>
</table></div>
<?php include __DIR__.'/../footer.php'; ?>
