<?php
$mysqli = new mysqli("mysql", "user1", "user1password");
$mysqli->select_db("testdb");
$mysqli->set_charset("utf8");

$sql = "select * from ranklist order by score desc";
$res = $mysqli->query($sql);

$num = 1;
echo "<table border='2'>";
while ($row = $res->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $num . "</td>";
    echo "<td>" . $row['name'] . "</td>";
    echo "<td>" . $row['score'] . "</td>";
    echo "</tr>";
    $num++;
}
echo "</table>";

$res->free();
$mysqli->close();
?>
