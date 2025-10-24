<?php
// config.php - استخدم إعدادات الاستضافة
$host = "fdb1031.runhosting.com";
$db_name = "4694588_justifly";
$username = "4694588_justifly";
$password = "JjPp11111+";

$conn = new mysqli($host, $username, $password, $db_name);

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>