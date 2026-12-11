<?php
require_once '../config/db.php';
require_once '../includes/csrf.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    }
    if (($_SESSION['role'] ?? '') === 'teacher') {
        header('Location: ../teacher/dashboard.php');
        exit;
    }
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, full_name, email, password_hash, role, subject_id, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['role'] === 'teacher' && $user['status'] !== 'approved') {
            $error = 'Your teacher account status is currently ' . strtoupper($user['status']) . '. Please wait for administrator approval.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['subject_id'] = $user['subject_id'] !== null ? (int)$user['subject_id'] : null;

            if ($user['role'] === 'admin') {
                header('Location: ../admin/dashboard.php');
                exit;
            }
            header('Location: ../teacher/dashboard.php');
            exit;
        }
    }
}

include '../includes/header.php';
?>

<div class="container">
    <div class="hero-box" style="max-width: 520px; margin: 20px auto;">
        <span class="hero-tag">Staff Portal</span>
        <h2>Login</h2>
        <p class="subtitle">Sign in as an Administrator or approved Teacher.</p>

        <?php if ($error !== ''): ?>
            <p class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="POST" class="search-form" id="login-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email Address:</label>
                <input id="email" type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input id="password" type="password" name="password" required>
            </div>

            <button type="submit">Sign In</button>
        </form>

        <p style="text-align: center; margin-top: 18px; font-size: 14px;">
            New teacher? <a href="register.php">Create a Teacher Account</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>