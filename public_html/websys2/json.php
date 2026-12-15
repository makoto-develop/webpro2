<?php
$mysqli = new mysqli("mysql", "user1", "user1password");
$mysqli->select_db("testdb");
$mysqli->set_charset("utf8");

$sql = "select * from ranklist order by score desc";
$res = $mysqli->query($sql);

$ranking = array();
while ($row = $res->fetch_assoc()) {
    $ranking[] = array(
        'name' => $row['name'],
        'score' => $row['score']
    );
}
$res->free();
$mysqli->close();

header('Content-Type: application/json');
echo json_encode($ranking);
?>
