<?php
require_once __DIR__ . '/connection.php';

echo '✅ MySQL 連線成功！<br>';

$result = mysqli_query($link, 'SELECT DATABASE()');
$row = mysqli_fetch_row($result);

echo '目前資料庫：' . htmlspecialchars($row[0]) . '<br>';

$result = mysqli_query($link, 'SHOW TABLES');

echo '資料表數量：' . mysqli_num_rows($result) . '<br>';
echo '<hr>';

while ($row = mysqli_fetch_row($result)) {
    echo htmlspecialchars($row[0]) . '<br>';
}