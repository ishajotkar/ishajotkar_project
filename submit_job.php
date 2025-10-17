<?php
include 'config.php';
$name = $mysqli->real_escape_string($_POST['name'] ?? '');
$phone = $mysqli->real_escape_string($_POST['phone'] ?? '');
$experience = $mysqli->real_escape_string($_POST['experience'] ?? '');
$skills = $mysqli->real_escape_string($_POST['skills'] ?? '');
if(!$name || !$phone){ header('Location: job.php?msg=missing'); exit; }
$stmt = $mysqli->prepare('INSERT INTO jobs (name,phone,experience,skills) VALUES (?,?,?,?)');
$stmt->bind_param('ssss',$name,$phone,$experience,$skills);
$stmt->execute();
header('Location: job.php?msg=applied');
exit;
