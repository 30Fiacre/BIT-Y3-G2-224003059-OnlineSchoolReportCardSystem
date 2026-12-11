<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reg_number = trim($_POST['reg_number']);
    $full_name = trim($_POST['full_name']);
    $class_name = trim($_POST['class_name']);

    if (empty($reg_number) || empty($full_name) || empty($class_name)) {
        $error = "All fields are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (reg_number, full_name, class_name) VALUES (?, ?, ?)");
            $stmt->execute([$reg_number, $full_name, $class_name]);
            $success = "Student registered successfully!";
        } catch (PDOException $e) {
            $error = "Registration Error: A student with Registration Number '$reg_number' already exists.";
        }
    }
}

include '../includes/header.php';
?>
<div class="container" style="max-width: 600px;">
    <h2>Register New Student</h2>
    <p style="text-align: center;"><a href="dashboard.php">&larr; Back to Admin Dashboard</a></p>

    <?php if ($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
    <?php if ($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>

    <form method="POST" class="form-card" style="max-width: 100%;">
        <div class="form-group">
            <label>Registration Number:</label>
            <input type="text" name="reg_number">
        </div>

        <div class="form-group">
            <label>Full Name:</label>
            <input type="text" name="full_name">
        </div>

        <div class="form-group">
            <label>Class Name:</label>
            <input type="text" name="class_name">
        </div>

        <button type="submit">Register Student</button>
    </form>
</div>
<?php include '../includes/footer.php'; ?>