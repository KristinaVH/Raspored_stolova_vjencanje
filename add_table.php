<?php
session_start();
require 'config.php';

$uid = $_SESSION['uid'];

if ($_POST) {

    $type = $_POST['type'];
    $seats = $_POST['seats'];

    if ($type === 'mladenacki') {

        $name = "Mladenački stol";

        $insert = $pdo->prepare("
            INSERT INTO tables (name, seats, shape, user_id)
            VALUES (?, ?, ?, ?)
        ");
        $insert->execute([$name, $seats, 'mladenacki', $uid]);

        header("Location: index.php");
        exit;
    }

    if ($type === 'gosti') {

        $q = $pdo->prepare("
            SELECT CAST(SUBSTRING(name, 6) AS UNSIGNED) AS br
            FROM tables
            WHERE user_id=? AND name LIKE 'Stol %'
            ORDER BY br ASC
        ");
        $q->execute([$uid]);
        $numbers = $q->fetchAll(PDO::FETCH_COLUMN);

        $newNumber = 1;
        foreach ($numbers as $n) {
            if ($n == $newNumber) {
                $newNumber++;
            } else {
                break; 
            }
        }

        $name = "Stol " . $newNumber;

        $insert = $pdo->prepare("
            INSERT INTO tables (name, seats, shape, user_id)
            VALUES (?, ?, ?, ?)
        ");
        $insert->execute([$name, $seats, 'gosti', $uid]);

        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Novi stol</title>
</head>
<body>

<h3>Novi stol</h3>

<form method="post">
    <label>Broj mjesta:</label><br>
    <input type="number" name="seats" required min="1"><br><br>

    <label>Tip stola:</label><br>
    <select name="type" required>
        <option value="gosti">Stol za goste</option>
        <option value="mladenacki">Mladenački stol</option>
    </select>
    <br><br>

    <button type="submit">Spremi</button>
</form>

<br>
<a href="index.php">Nazad</a>

</body>
</html>