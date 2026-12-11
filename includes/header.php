<?php
require_once __DIR__ . '/csrf.php';

$header_script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$header_base = preg_replace('#/(admin|teacher|auth|api)$#', '', $header_script_dir);
if ($header_base === '/' || $header_base === '.') {
    $header_base = '';
}

$current_script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$is_home_page = ($current_script === 'index.php' && !preg_match('#/(admin|teacher|auth|api)$#', $header_script_dir));
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? '';

$base_url = htmlspecialchars($header_base, ENT_QUOTES, 'UTF-8');
$login_href = $base_url . '/auth/login.php';
$logout_href = $base_url . '/auth/logout.php';
$dashboard_href = ($user_role === 'admin')
    ? $base_url . '/admin/dashboard.php'
    : $base_url . '/teacher/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online School Report Card System</title>
    <script>
    (function () {
        try {
            if (localStorage.getItem('portalTheme') === 'dark') {
                document.documentElement.classList.add('dark-mode');
            }
        } catch (e) {}
    })();
    </script>
    <link rel="stylesheet" href="<?= $base_url ?>/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="page-wrapper">
    <nav class="portal-nav no-print">
        <div class="brand-badge">OSRCS</div>
        <div class="nav-links">
            <?php if (!$is_logged_in): ?>
                <?php if ($is_home_page): ?>
                    <button type="button" id="nav-home-btn" class="nav-pill active" data-section="home">Home</button>
                    <button type="button" id="nav-lookup-btn" class="nav-pill" data-section="lookup">Check Student Report Card</button>
                    <button type="button" id="nav-guide-btn" class="nav-pill" data-section="guide">User Guide</button>
                    <button type="button" id="nav-support-btn" class="nav-pill" data-section="support">Contact Support</button>
                <?php else: ?>
                    <a href="<?= $base_url ?>/index.php?section=home#home-section" class="nav-pill">Home</a>
                    <a href="<?= $base_url ?>/index.php?section=lookup#lookup-section" class="nav-pill">Check Student Report Card</a>
                    <a href="<?= $base_url ?>/index.php?section=guide#guide-section" class="nav-pill">User Guide</a>
                    <a href="<?= $base_url ?>/index.php?section=support#support-section" class="nav-pill">Contact Support</a>
                <?php endif; ?>
                <a href="<?= $login_href ?>" id="login-register-link" class="nav-pill nav-outline">Login / Register</a>
            <?php else: ?>
                <a href="<?= $base_url ?>/index.php" class="nav-pill">Portal Home</a>
                <?php if ($user_role === 'admin' || $user_role === 'teacher'): ?>
                    <a href="<?= $dashboard_href ?>" class="nav-pill active">Dashboard</a>
                <?php endif; ?>
                <a href="<?= $logout_href ?>" class="nav-pill nav-outline">Logout</a>
            <?php endif; ?>
        </div>
    </nav>
    <div class="portal-nav-spacer no-print"></div>