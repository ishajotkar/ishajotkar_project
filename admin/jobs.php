<?php session_start(); include __DIR__.'/../config.php'; if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; } include __DIR__.'/../header.php';
$res = $mysqli->query('SELECT * FROM jobs ORDER BY id DESC');
?>
<div class="container"><h2>Job Applications</h2><table class="table"><tr><th>Name</th><th>Phone</th><th>Experience</th><th>Skills</th><th>Time</th></tr>
<?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['phone']).'</td><td>'.htmlspecialchars($r['experience']).'</td><td>'.htmlspecialchars($r['skills']).'</td><td>'.$r['created_at'].'</td></tr>'; } ?>
</table></div><?php include __DIR__.'/../footer.php'; ?>