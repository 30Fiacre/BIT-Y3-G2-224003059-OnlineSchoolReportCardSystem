<?php
// config/db.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$port = '3307'; // Change to '3306' if your MySQL server uses port 3306
$dbname = 'online_report_card_system'; // Change to your exact database name in phpMyAdmin
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 5,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    die('Database connection failed (' . htmlspecialchars("{$host}:{$port}", ENT_QUOTES, 'UTF-8') . '): ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}