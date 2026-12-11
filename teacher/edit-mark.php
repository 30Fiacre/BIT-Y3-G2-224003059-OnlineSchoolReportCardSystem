<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../auth/login.php');
    exit;
}

$teacher_id = (int)$_SESSION['user_id'];
$mark_id = (int)($_GET['mark_id'] ?? $_POST['mark_id'] ?? 0);
$error = '';
$success = '';

function calculateGrade(float $total): string
{
    if ($total >= 80) return 'A';
    if ($total >= 70) return 'B';
    if ($total >= 60) return 'C';
    if ($total >= 50) return 'D';
    return 'F';
}

$stmt = $pdo->prepare("
    SELECT m.*, s.full_name AS student_name, s.reg_number, s.class_name, sub.name AS subject_name
    FROM marks m
    JOIN students s ON m.student_id = s.student_id
    JOIN subjects sub ON m.subject_id = sub.subject_id
    WHERE m.mark_id = ? AND m.teacher_id = ?
    LIMIT 1
");
$stmt->execute([$mark_id, $teacher_id]);
$mark = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mark) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_mark'])) {
    $cat_raw = $_POST['cat_marks'] ?? '';
    $exam_raw = $_POST['exam_marks'] ?? '';

    if (!is_numeric($cat_raw) || !is_numeric($exam_raw)) {
        $error = 'CAT and EXAM marks must be valid numbers.';
    } else {
        $cat_marks = round((float)$cat_raw, 2);
        $exam_marks = round((float)$exam_raw, 2);

        if ($cat_marks < 0 || $cat_marks > 50 || $exam_marks < 0 || $exam_marks > 50) {
            $error = 'CAT marks must be between 0 and 50, and EXAM marks must be between 0 and 50.';
        } else {
            $total_marks = round($cat_marks + $exam_marks, 2);
            $grade = calculateGrade($total_marks);

            $upd = $pdo->prepare("
                UPDATE marks
                SET cat_marks = ?, exam_marks = ?, marks_obtained = ?, grade = ?
                WHERE mark_id = ? AND teacher_id = ?
            ");
            $upd->execute([$cat_marks, $exam_marks, $total_marks, $grade, $mark_id, $teacher_id]);

            $mark['cat_marks'] = $cat_marks;
            $mark['exam_marks'] = $exam_marks;
            $mark['marks_obtained'] = $total_marks;
            $mark['grade'] = $grade;
            $success = 'Mark updated successfully.';
        }
    }
}

include '../includes/header.php';
?>

<div class="container">
    <h1>Edit Student Mark</h1>
    <p class="subtitle" style="margin-bottom: 18px;">
        <strong><?= htmlspecialchars($mark['student_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        (<?= htmlspecialchars($mark['class_name'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($mark['subject_name'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($mark['term'], ENT_QUOTES, 'UTF-8') ?>)
        <span class="footer-sep">|</span>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

    <?php if ($error !== ''): ?>
        <p class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p class="success-msg"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" action="edit-mark.php?mark_id=<?= (int)$mark_id ?>" class="search-form">
        <input type="hidden" name="mark_id" value="<?= (int)$mark_id ?>">

        <div class="form-group">
            <label for="edit_cat_marks">CAT Marks (0&ndash;50):</label>
            <input id="edit_cat_marks" type="number" step="0.01" min="0" max="50" name="cat_marks" value="<?= htmlspecialchars((string)floatval($mark['cat_marks']), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div class="form-group">
            <label for="edit_exam_marks">EXAM Marks (0&ndash;50):</label>
            <input id="edit_exam_marks" type="number" step="0.01" min="0" max="50" name="exam_marks" value="<?= htmlspecialchars((string)floatval($mark['exam_marks']), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <button type="submit" name="update_mark">Update Mark</button>
    </form>
</div> <!-- End .container -->

<?php include '../includes/footer.php'; ?>