<?php
// config.php - project configuration

// Base URL (adjust if your folder name differs)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/modern_lights_complete_v2');
}

// Database credentials
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'modern_lights';

// connect to MySQL (no DB selected yet)
$mysqli = new mysqli($db_host, $db_user, $db_pass);
if ($mysqli->connect_error) {
    die('DB Connect Error: ' . $mysqli->connect_error);
}

// Create DB if not exists and select it
$mysqli->query("CREATE DATABASE IF NOT EXISTS `".$db_name."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$mysqli->select_db($db_name);

// Stripe test credentials
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_51S7zAOPK1iEylC7PkZ2LQuzxdbVUpO5cR09i6PfTTAVmhY9WOEjBUicLtPK1o9AzvjpNdeKaJWkMtu4QC9pwPdfo00IeYHXgEQ');
define('STRIPE_SECRET_KEY', 'sk_test_51S7zAOPK1iEylC7P6U1s5qrcKh6piSQzh61zRSKNPbCvVs46RPD4GAmntvfYxzJkDm1gcfmaqDCnPLnjUjdBfRrt00HbDK3PYH');
define('STRIPE_SUCCESS_URL', 'http://localhost/modern_lights_complete_v2/order_success.php?session_id={CHECKOUT_SESSION_ID}');
define('STRIPE_CANCEL_URL',  'http://localhost/modern_lights_complete_v2/checkout.php');

// ------------------------
// (Optional) initialize DB tables from init SQL if you want
// ------------------------
// $create = file_get_contents(__DIR__.'/init_db.sql');
// $mysqli->multi_query($create);
// do { if ($mysqli->more_results()) $mysqli->next_result(); else break; } while(true);

// ensure admin user exists (username: admin password: admin123)
$check = $mysqli->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$adminUser = 'admin';
$check->bind_param('s', $adminUser);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $ins = $mysqli->prepare('INSERT INTO users (username, password, role) VALUES (?,?,?)');
    $role = 'admin';
    $ins->bind_param('sss', $adminUser, $hash, $role);
    $ins->execute();
}
$check->close();
