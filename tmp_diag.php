<?php
require 'config/database.php';

$stmt = $pdo->query("SHOW VARIABLES LIKE 'character_set_%'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Variable_name'] . '=' . $row['Value'] . PHP_EOL;
}
echo "---" . PHP_EOL;
$stmt = $pdo->query("SHOW VARIABLES LIKE 'collation_%'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Variable_name'] . '=' . $row['Value'] . PHP_EOL;
}
echo "---" . PHP_EOL;
$stmt = $pdo->query("SHOW CREATE TABLE activity_logs");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Create Table'] . PHP_EOL;
}
echo "---" . PHP_EOL;
$stmt = $pdo->query("SELECT id, action, description FROM activity_logs ORDER BY id DESC LIMIT 10");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
