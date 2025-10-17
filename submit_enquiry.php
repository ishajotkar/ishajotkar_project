<?php
include 'config.php';
$name = $_POST['name'] ?? '';
$phone = $_POST['phone'] ?? '';
$email = $_POST['email'] ?? '';
$message = $_POST['message'] ?? '';
if(!$name || !$phone){ header('Location: index.php?msg=missing'); exit; }
$stmt = $mysqli->prepare('INSERT INTO enquiries (name,phone,email,message) VALUES (?,?,?,?)');
$stmt->bind_param('ssss',$name,$phone,$email,$message);
$stmt->execute();
header('Location: index.php?msg=sent');
exit;
