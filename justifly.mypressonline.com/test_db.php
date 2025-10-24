<?php
$host = "fdb1031.runhosting.com";
$username = "4694588_justifly";
$password = "JjPp11111+";
$dbname = "4694588_justifly";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("❌ فشل الاتصال: " . $conn->connect_error);
} else {
    echo "✅ تم الاتصال بنجاح!";
}

// اختبار إذا كان الجدول موجود
$result = $conn->query("SHOW TABLES LIKE 'absences'");
if ($result->num_rows > 0) {
    echo "✅ الجدول موجود";
} else {
    echo "❌ الجدول غير موجود";
}

$conn->close();
?>