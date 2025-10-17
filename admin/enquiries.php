<?php session_start(); include __DIR__.'/../config.php'; if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; } include __DIR__.'/../header.php';
$res = $mysqli->query('SELECT * FROM enquiries ORDER BY id DESC');
?>
<div class="container"><h2>Enquiries</h2><table class="table"><tr><th>Name</th><th>Phone</th><th>Email</th><th>Message</th><th>Time</th></tr>
<?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['phone']).'</td><td>'.htmlspecialchars($r['email']).'</td><td>'.htmlspecialchars($r['message']).'</td><td>'.$r['created_at'].'</td></tr>'; } ?>
</table></div><?php include __DIR__.'/../footer.php'; ?>