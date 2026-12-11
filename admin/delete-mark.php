<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$mark_id = $_GET['mark_id'] ?? null;

if ($mark_id) {
    $stmt = $pdo->prepare("DELETE FROM marks WHERE mark_id = ?");
    $stmt->execute([$mark_id]);
}

header("Location: dashboard.php");
exit();
?>