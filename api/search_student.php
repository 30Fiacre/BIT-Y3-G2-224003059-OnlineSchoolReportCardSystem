<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';

$q = trim($_GET['q'] ?? '');
if ($q === '' || mb_strlen($q) < 2) {
    echo json_encode(['status' => 'ok', 'results' => []]);
    exit;
}

try {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare('
        SELECT student_id, reg_number, full_name, class_name
        FROM students
        WHERE reg_number LIKE ? OR full_name LIKE ?
        ORDER BY full_name ASC
        LIMIT 8
    ');
    $stmt->execute([$like, $like]);

    echo json_encode([
        'status' => 'ok',
        'results' => $stmt->fetchAll()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to search students.'
    ]);
}