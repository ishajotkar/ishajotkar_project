<?php
// user_register.php
if (session_status() == PHP_SESSION_NONE) session_start();
include 'config.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!$username || !$password || !$name) {
        $errors[] = 'Please fill required fields';
    } else {
        // check username
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows) {
            $errors[] = 'Username already taken';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';
            $ins = $mysqli->prepare('INSERT INTO users (username,password,role) VALUES (?,?,?)');
            $ins->bind_param('sss', $username, $hash, $role);
            if ($ins->execute()) {
                // store profile info in a basic way: name/phone in a simple table or reuse enquiries/jobs — for now store name/phone in session
                $_SESSION['user_id'] = $ins->insert_id;
                $_SESSION['user_username'] = $username;
                $_SESSION['user_name'] = $name;
                // redirect to account or previous page
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Failed to create account';
            }
        }
    }
}
?>
<?php include 'header.php'; ?>
<div class="container">
  <h2>Register</h2>
  <?php if($errors) foreach($errors as $e) echo '<div class="alert alert-danger">'.htmlspecialchars($e).'</div>'; ?>
  <form method="post">
    <div class="mb-2"><input name="name" class="form-control" placeholder="Full name" required></div>
    <div class="mb-2"><input name="phone" class="form-control" placeholder="Phone"></div>
    <div class="mb-2"><input name="username" class="form-control" placeholder="Choose username" required></div>
    <div class="mb-2"><input name="password" type="password" class="form-control" placeholder="Password" required></div>
    <button class="btn btn-primary">Create account</button>
  </form>
</div>
<?php include 'footer.php'; ?>
