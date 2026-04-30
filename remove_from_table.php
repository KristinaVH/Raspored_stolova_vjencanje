<?php
session_start();
require 'config.php';

$uid = $_SESSION['uid'];
$gid = $_GET['id'] ?? null;

if(!$gid) exit("no id");

$st = $pdo->prepare("SELECT * FROM guests WHERE id=? AND user_id=?");
$st->execute([$gid, $uid]);
if(!$st->fetch()) exit("no");

$pdo->prepare("UPDATE guests SET table_id=NULL WHERE id=?")->execute([$gid]);

header("Location: index.php");
exit;
?>
