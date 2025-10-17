<?php session_start(); include __DIR__.'/../config.php'; if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; } include __DIR__.'/../header.php';
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['add'])){
  $t = $_POST['title']; $c = $_POST['content'];
  $s = $mysqli->prepare('INSERT INTO notices (title,content) VALUES (?,?)'); $s->bind_param('ss',$t,$c); $s->execute();
  echo '<div class="alert alert-success">Notice posted</div>';
}
$res = $mysqli->query('SELECT * FROM notices ORDER BY id DESC');
?>
<div class="container"><h2>Manage Notices</h2>
<form method="post"><input name="title" class="form-control mb-2" placeholder="Title"><textarea name="content" class="form-control mb-2" placeholder="Content"></textarea><button name="add" class="btn btn-primary">Post Notice</button></form>
<table class="table mt-3"><tr><th>Title</th><th>Content</th><th>Time</th></tr><?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.htmlspecialchars($r['title']).'</td><td>'.htmlspecialchars($r['content']).'</td><td>'.$r['created_at'].'</td></tr>'; } ?></table>
</div><?php include __DIR__.'/../footer.php'; ?>