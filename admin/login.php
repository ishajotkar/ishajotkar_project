<?php
session_start();
include __DIR__.'/../config.php';
$msg='';
if($_SERVER['REQUEST_METHOD']=='POST'){
  $user = $_POST['username'] ?? '';
  $pass = $_POST['password'] ?? '';
  $stmt = $mysqli->prepare('SELECT id,username,password FROM users WHERE username=? LIMIT 1');
  $stmt->bind_param('s',$user);
  $stmt->execute();
  $res = $stmt->get_result();
  if($res->num_rows){
    $u = $res->fetch_assoc();
    if(password_verify($pass,$u['password'])){
      $_SESSION['admin_logged'] = true;
      $_SESSION['admin_user'] = $u['username'];
      header('Location: dashboard.php'); exit;
    }
  }
  $msg='Invalid credentials';
}
?>
<?php include __DIR__.'/../header.php'; ?>
<div class="container"><h2>Admin Login</h2>
<form method="post">
  <div class="mb-2"><input name="username" class="form-control" placeholder="Username"></div>
  <div class="mb-2"><input name="password" type="password" class="form-control" placeholder="Password"></div>
  <button class="btn btn-primary">Login</button>
  <?php if($msg) echo '<div class="mt-2 text-danger">'.htmlspecialchars($msg).'</div>'; ?>
</form></div>
<?php include __DIR__.'/../footer.php'; ?>
