<?php
$configPath = __DIR__ . '/connection.local.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('請依 README.md 建立 connection.local.php');
}
require $configPath;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $link = mysqli_connect($location, $account, $password, $database, $port);
    mysqli_set_charset($link, 'utf8mb4');
} catch (mysqli_sql_exception $error) {
    error_log('web_shop database connection error ' . $error->getCode());
    http_response_code(500);
    exit('資料庫連線失敗，請確認服務、連線設定與資料庫是否已建立。');
}