<?php
$name = $_POST["namae"];
$score = $_POST["tensu"];

$mysqli = new mysqli("mysql", "user1", "user1password");
$mysqli->select_db("testdb");
$mysqli->set_charset("utf8");

$sql = "insert into ranklist (name,score,mode) values ('{$name}', {$score}, 1);";
$res = $mysqli->query($sql);
$mysqli->close();

// ↓デバックのため（後ほど削除）
header("Location: ./info.php");
exit;
?>
