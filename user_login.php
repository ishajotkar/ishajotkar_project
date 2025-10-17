<?php
// user_login.php
if (session_status() == PHP_SESSION_NONE) session_start();
include 'config.php';

$msg = '';

// Prefer session-stored redirect (set by pages that require login), otherwise read ?redirect=
$redirect = '';
if (!empty($_SESSION['after_login_redirect'])) {
    $redirect = $_SESSION['after_login_redirect'];
} else {
    $redirect = $_GET['redirect'] ?? 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $provided_redirect = $_POST['redirect'] ?? '';

    $stmt = $mysqli->prepare('SELECT id,username,password FROM users WHERE username=? LIMIT 1');
    $stmt->bind_param('s',$username);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) {
        $u = $res->fetch_assoc();
        if (password_verify($password, $u['password'])) {
            // successful login
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user_username'] = $u['username'];
            // unset any previous login error
            unset($_SESSION['login_error']);

            // determine where to redirect:
            // priority: session after_login_redirect -> hidden form redirect -> default index.php
            if (!empty($_SESSION['after_login_redirect'])) {
                $go = $_SESSION['after_login_redirect'];
                unset($_SESSION['after_login_redirect']);
                header('Location: ' . $go);
                exit;
            } elseif (!empty($provided_redirect)) {
                // sanitize provided redirect to prevent header injection
                $safe = htmlspecialchars($provided_redirect);
                header('Location: ' . $safe);
                exit;
            } else {
                header('Location: index.php');
                exit;
            }
        } else {
            $msg = 'Invalid credentials';
        }
    } else {
        $msg = 'Invalid credentials';
    }
}
?>
<?php include 'header.php'; ?>
<div class="container">
  <h2>Login</h2>
  <?php if($msg) echo '<div class="alert alert-danger">'.htmlspecialchars($msg).'</div>'; ?>
  <form method="post">
    <input name="username" class="form-control mb-2" placeholder="Username" required>
    <input name="password" type="password" class="form-control mb-2" placeholder="Password" required>
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
    <button class="btn btn-primary">Login</button>
  </form>
  <p class="mt-2">No account? <a href="user_register.php">Register here</a></p>
</div>
<?php include 'footer.php'; ?>
