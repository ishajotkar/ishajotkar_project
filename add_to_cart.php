<?php
include 'config.php';
session_start();
$id = isset($_GET['id'])?intval($_GET['id']):0;
$qty = isset($_GET['qty'])?intval($_GET['qty']):1;
if($id<=0){ header('Location: products.php'); exit; }

// fetch product basic info
$stmt = $mysqli->prepare('SELECT id,name,price,stock FROM products WHERE id=? LIMIT 1');
$stmt->bind_param('i',$id);
$stmt->execute();
$res = $stmt->get_result();
if(!$res->num_rows){ header('Location: products.php'); exit; }
$p = $res->fetch_assoc();

if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if(isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id] += $qty;
else $_SESSION['cart'][$id] = $qty;

header('Location: cart.php'); exit;
