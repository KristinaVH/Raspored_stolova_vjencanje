<?php
session_start();
require 'config.php';

if(!isset($_SESSION['uid'])){
    http_response_code(403);
    exit("not logged in");
}

$uid = $_SESSION['uid'];

$data = file_get_contents("php://input");
$tables = json_decode($data, true);

if(!$tables){
    http_response_code(400);
    exit("invalid data");
}

$stmt = $pdo->prepare("UPDATE tables SET position=? WHERE id=? AND user_id=?");

foreach ($tables as $t) {
    $stmt->execute([
        intval($t['position']),
        intval($t['id']),
        $uid
    ]);
}

echo "ok";