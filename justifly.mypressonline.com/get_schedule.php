<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing schedule ID']);
    exit();
}

$schedule_id = $_GET['id'];
$teacher_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT * FROM schedule 
    WHERE id = ? AND teacher_id = ?
");
$stmt->bind_param("ii", $schedule_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Schedule not found']);
    exit();
}

$schedule = $result->fetch_assoc();
echo json_encode($schedule);
?>