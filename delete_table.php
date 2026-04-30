<?php
session_start(); require 'config.php';
$uid=$_SESSION['uid']; $tid=$_GET['id']??null;
if(!$tid) exit('no id');
$st=$pdo->prepare('SELECT * FROM tables WHERE id=? AND user_id=?');
$st->execute([$tid,$uid]);
if(!$st->fetch()) exit('no');
$pdo->prepare('UPDATE guests SET table_id=NULL WHERE table_id=?')->execute([$tid]);
$pdo->prepare('DELETE FROM tables WHERE id=?')->execute([$tid]);
header('Location:index.php');
?>