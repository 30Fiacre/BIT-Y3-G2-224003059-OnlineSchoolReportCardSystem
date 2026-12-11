<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$mark_id = $_GET['mark_id'] ?? null;
$success = '';
$error = '';

if (!$mark_id) {
    header("Location: dashboard.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT m.*, s.full_name, s.reg_number, s.class_name, sub.name AS subject_name 
    FROM marks m 
    JOIN students s ON m.student_id = s.student_id 
    JOIN subjects sub ON m.subject_id = sub.subject_id 
    WHERE m.mark_id = ?
");
$stmt->execute([$mark_id]);
$mark = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mark) {
    die("Mark record not found.");
}

$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = $_POST['subject_id'];
    $term = trim($_POST['term']);
    $cat = floatval($_POST['cat_marks']);
    $exam = floatval($_POST['exam_marks']);
    $total = $cat + $exam;

    if ($total >= 80) $grade = 'A';
    elseif ($total >= 70) $grade = 'B';
    elseif ($total >= 60) $grade = 'C';
    elseif ($total >= 50) $grade = 'D';
    else $grade = 'F';

    try {
        $update = $pdo->prepare("
            UPDATE marks 
            SET subject_id = ?, term = ?, cat_marks = ?, exam_marks = ?, marks_obtained = ?, grade = ? 
            WHERE mark_id = ?
        ");
        $update->execute([$subject_id, $term, $cat, $exam, $total, $grade, $mark_id]);
        $success = "Mark updated! New Total: $total / 100 (Grade: $grade)";

        $stmt->execute([$mark_id]);
        $mark = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Duplicate Error: A mark for this subject and term already exists for this student.";
    }
}

include '../includes/header.php';
?>
<div class="container">
    <h2>Admin: Edit Student Mark</h2>
    <p><a href="dashboard.php">&larr; Back to Admin Dashboard</a></p>
    <p>
        Student: <strong><?= htmlspecialchars($mark['full_name']) ?></strong> 
        (Reg No: <strong><?= htmlspecialchars($mark['reg_number']) ?></strong> | Class: <?= htmlspecialchars($mark['class_name']) ?>)
    </p>

    <?php if ($success): ?><p class="success-msg"><?= $success ?></p><?php endif; ?>
    <?php if ($error): ?><p class="error-msg"><?= $error ?></p><?php endif; ?>

    <form method="POST" class="form-card">
        <div class="form-group">
            <label>Subject:</label>
            <select name="subject_id" required>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?= $sub['subject_id'] ?>" <?= $sub['subject_id'] == $mark['subject_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sub['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Term:</label>
            <select name="term" required>
                <option value="Term 1" <?= $mark['term'] === 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                <option value="Term 2" <?= $mark['term'] === 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                <option value="Term 3" <?= $mark['term'] === 'Term 3' ? 'selected' : '' ?>>Term 3</option>
            </select>
        </div>
        <div class="form-group">
            <label>CAT Marks (Max 50):</label>
            <input type="number" step="0.01" min="0" max="50" name="cat_marks" value="<?= floatval($mark['cat_marks']) ?>" required>
        </div>
        <div class="form-group">
            <label>EXAM Marks (Max 50):</label>
            <input type="number" step="0.01" min="0" max="50" name="exam_marks" value="<?= floatval($mark['exam_marks']) ?>" required>
        </div>
        <button type="submit">Save Changes</button>
    </form>
</div>
<?php include '../includes/footer.php'; ?>