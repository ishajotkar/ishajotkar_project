<?php session_start(); include __DIR__.'/../config.php'; if(!isset($_SESSION['admin_logged'])){ header('Location: login.php'); exit; } include __DIR__.'/../header.php';
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['add'])){
  $t=$_POST['title']; $m=$_POST['message']; $img=$_POST['image']; $act=isset($_POST['active'])?1:0;
  $s=$mysqli->prepare('INSERT INTO banners (title,message,image,active) VALUES (?,?,?,?)'); $s->bind_param('sssi',$t,$m,$img,$act); $s->execute();
  echo '<div class="alert alert-success">Banner added</div>';
}
if(isset($_GET['deactivate'])){ $id=intval($_GET['deactivate']); $mysqli->query('UPDATE banners SET active=0 WHERE id='.$id); header('Location: banners.php'); exit; }
if(isset($_GET['activate'])){ $id=intval($_GET['activate']); $mysqli->query('UPDATE banners SET active=1 WHERE id='.$id); header('Location: banners.php'); exit; }
$res=$mysqli->query('SELECT * FROM banners ORDER BY id DESC');
?>
<div class="container"><h2>Manage Banners</h2>
<form method="post"><input name="title" class="form-control mb-2" placeholder="Title"><input name="image" class="form-control mb-2" placeholder="Image path (e.g. assets/images/banner.jpg)"><textarea name="message" class="form-control mb-2" placeholder="Message"></textarea><label><input type="checkbox" name="active"> Active</label><br><button name="add" class="btn btn-primary mt-2">Add Banner</button></form>
<table class="table mt-3"><tr><th>Title</th><th>Message</th><th>Image</th><th>Active</th><th>Actions</th></tr>
<?php while($r=$res->fetch_assoc()){ echo '<tr><td>'.htmlspecialchars($r['title']).'</td><td>'.htmlspecialchars($r['message']).'</td><td>'.htmlspecialchars($r['image']).'</td><td>'.($r['active']? 'Yes':'No').'</td><td>' . ($r['active']? '<a href="?deactivate='.$r['id'].'" class="btn btn-sm btn-warning">Deactivate</a>' : '<a href="?activate='.$r['id'].'" class="btn btn-sm btn-success">Activate</a>') . '</td></tr>'; } ?>
</table></div><?php include __DIR__.'/../footer.php'; ?>