<?php
require_once '../config/db.php';
require_once '../includes/csrf.php';

$error = '';
$success = '';
$full_name = '';
$email = '';
$subject_id = '';

$subjects = $pdo->query('SELECT subject_id, code, name FROM subjects ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $email === '' || $subject_id <= 0 || $password === '') {
        $error = 'Please fill in all required fields and select an assigned subject.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Password and confirmation password do not match.';
    } else {
        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with that email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, role, subject_id, status) VALUES (?, ?, ?, 'teacher', ?, 'pending')"
            );
            $ins->execute([$full_name, $email, $hash, $subject_id]);
            $success = 'Teacher registration submitted. Your account is pending administrator approval.';
            $full_name = '';
            $email = '';
            $subject_id = '';
        }
    }
}

include '../includes/header.php';
?>

<div class="container">
    <div class="hero-box" style="max-width: 540px; margin: 20px auto;">
        <span class="hero-tag">Teacher Onboarding</span>
        <h2>Teacher Registration</h2>
        <p class="subtitle">Register your teacher account and wait for administrator approval.</p>

        <?php if ($error !== ''): ?>
            <p class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <p class="success-msg"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="POST" class="search-form" id="register-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="full_name">Full Name:</label>
                <input id="full_name" type="text" name="full_name" value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address:</label>
                <input id="email" type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="subject_id">Assigned Subject:</label>
                <select id="subject_id" name="subject_id" required>
                    <option value="">Select Subject</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?= (int)$sub['subject_id'] ?>" <?= ((int)$subject_id === (int)$sub['subject_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sub['name'] . ' (' . $sub['code'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input id="password" type="password" name="password" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input id="confirm_password" type="password" name="confirm_password" minlength="6" required>
            </div>

            <button type="submit">Register Account</button>
        </form>

        <p style="text-align: center; margin-top: 18px; font-size: 14px;">
            Already registered? <a href="login.php">Go to Login</a>
        </p>
    </div>
</div>

<script>
document.getElementById('register-form').addEventListener('submit', function (e) {
    const pw = document.getElementById('password').value;
    const cpw = document.getElementById('confirm_password').value;
    if (pw.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long.');
    } else if (pw !== cpw) {
        e.preventDefault();
        alert('Password and confirmation password do not match.');
    }
});
</script>

<?php include '../includes/footer.php'; ?>