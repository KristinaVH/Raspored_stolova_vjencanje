<?php
session_start();
require 'config.php';

if(!isset($_SESSION['uid'])) exit("not_logged");

$uid = $_SESSION['uid'];
$name = trim($_POST['name'] ?? '');
$force = intval($_POST['force'] ?? 0);

if($name == ""){
    exit("empty");
}

$check = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE user_id=? AND name=?");
$check->execute([$uid, $name]);
$exists = $check->fetchColumn();

if($exists > 0 && !$force){
    exit("exists");
}

$stmt = $pdo->prepare("INSERT INTO guests (name, user_id) VALUES (?, ?)");
$stmt->execute([$name, $uid]);

echo "ok";