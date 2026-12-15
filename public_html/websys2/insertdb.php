<?php
// POST された JSON 文字列を取り出し
$json = file_get_contents("php://input");

// JSON 文字列を連想配列に変換
$contents = json_decode($json, true);

if (is_array($contents) && isset($contents["name"], $contents["score"], $contents["mode"])) {
    $mysqli = new mysqli("mysql", "user1", "user1password");
    $mysqli->select_db("testdb");
    $mysqli->set_charset("utf8");

    $name = $mysqli->real_escape_string((string)$contents["name"]);
    $score = (int)$contents["score"];
    $mode = (int)$contents["mode"];

    $sql = "insert into ranklist (name, score, mode) values ('%s', %d, %d)";
    $res = $mysqli->query(sprintf($sql, $name, $score, $mode));
    $mysqli->close();
}

// ↓デバックのため（後ほど削除）
header("Location: ./info.php");
exit;
?>
