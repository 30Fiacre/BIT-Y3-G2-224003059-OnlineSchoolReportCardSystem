<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$mark_id = $_GET['id'] ?? null;
$teacher_id = $_SESSION['user_id'];

if ($mark_id) {
    $stmt = $pdo->prepare("DELETE FROM marks WHERE mark_id = ? AND teacher_id = ?");
    $stmt->execute([$mark_id, $teacher_id]);
}

header("Location: dashboard.php");
exit();
?>