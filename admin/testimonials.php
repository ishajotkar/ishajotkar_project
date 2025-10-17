<?php session_start(); include __DIR__.'/../config.php'; if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; } include __DIR__.'/../header.php';
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['add'])){
  $n = $_POST['name']; $q = $_POST['quote'];
  $s = $mysqli->prepare('INSERT INTO testimonials (name,quote) VALUES (?,?)'); $s->bind_param('ss',$n,$q); $s->execute();
  echo '<div class="alert alert-success">Testimonial added</div>';
}
$res = $mysqli->query('SELECT * FROM testimonials ORDER BY id DESC');
?>
<div class="container"><h2>Manage Testimonials</h2>
<form method="post"><input name="name" class="form-control mb-2" placeholder="Name"><textarea name="quote" class="form-control mb-2" placeholder="Quote"></textarea><button name="add" class="btn btn-primary">Add</button></form>
<table class="table mt-3"><tr><th>Name</th><th>Quote</th><th>Time</th></tr><?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.htmlspecialchars($r['name']).'</td><td>'.htmlspecialchars($r['quote']).'</td><td>'.$r['created_at'].'</td></tr>'; } ?></table>
</div><?php include __DIR__.'/../footer.php'; ?>