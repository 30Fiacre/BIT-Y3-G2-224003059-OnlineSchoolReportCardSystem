<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../auth/login.php');
    exit;
}

$teacher_id = (int)$_SESSION['user_id'];
$display_name = trim((string)(
    $_SESSION['full_name']
    ?? $_SESSION['username']
    ?? $_SESSION['email']
    ?? 'Teacher'
));

$error = '';
$success = '';

$selected_class = trim((string)($_REQUEST['class_name'] ?? ''));
$selected_student_id = (int)($_REQUEST['student_id'] ?? 0);
$selected_subject_id = (int)($_REQUEST['subject_id'] ?? ($_SESSION['subject_id'] ?? 0));
$selected_term = trim((string)($_REQUEST['term'] ?? 'Term 1'));

$subjects = [];
try {
    $sub_q = $pdo->query('SELECT subject_id, name, code FROM subjects ORDER BY name ASC');
    $subjects = $sub_q->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Unable to load subjects.';
}

if ($selected_subject_id <= 0) {
    try {
        $prev_sub = $pdo->prepare('SELECT subject_id FROM marks WHERE teacher_id = ? ORDER BY mark_id DESC LIMIT 1');
        $prev_sub->execute([$teacher_id]);
        $found_id = $prev_sub->fetchColumn();
        if ($found_id) {
            $selected_subject_id = (int)$found_id;
        } elseif (!empty($subjects)) {
            $selected_subject_id = (int)$subjects[0]['subject_id'];
        }
    } catch (PDOException $e) {
        if (!empty($subjects)) {
            $selected_subject_id = (int)$subjects[0]['subject_id'];
        }
    }
}

function calculateGrade(float $total): string
{
    if ($total >= 80) return 'A';
    if ($total >= 70) return 'B';
    if ($total >= 60) return 'C';
    if ($total >= 50) return 'D';
    return 'F';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $selected_class = trim((string)($_POST['class_name'] ?? ''));
    $selected_student_id = (int)($_POST['student_id'] ?? 0);
    $selected_subject_id = (int)($_POST['subject_id'] ?? 0);
    $selected_term = trim((string)($_POST['term'] ?? ''));

    $cat_raw = $_POST['cat_marks'] ?? '';
    $exam_raw = $_POST['exam_marks'] ?? '';

    if ($selected_student_id <= 0 || $selected_subject_id <= 0 || $selected_term === '') {
        $error = 'Please select a student, subject, and term.';
    } elseif (!is_numeric($cat_raw) || !is_numeric($exam_raw)) {
        $error = 'CAT and EXAM marks must be valid numbers.';
    } else {
        $cat_marks = round((float)$cat_raw, 2);
        $exam_marks = round((float)$exam_raw, 2);

        if ($cat_marks < 0 || $cat_marks > 50 || $exam_marks < 0 || $exam_marks > 50) {
            $error = 'CAT marks must be between 0 and 50, and EXAM marks must be between 0 and 50.';
        } else {
            $total_marks = round($cat_marks + $exam_marks, 2);
            $grade = calculateGrade($total_marks);

            try {
                $sql = "
                    INSERT INTO marks (student_id, subject_id, teacher_id, term, cat_marks, exam_marks, marks_obtained, grade)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        teacher_id = VALUES(teacher_id),
                        cat_marks = VALUES(cat_marks),
                        exam_marks = VALUES(exam_marks),
                        marks_obtained = VALUES(marks_obtained),
                        grade = VALUES(grade)
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $selected_student_id,
                    $selected_subject_id,
                    $teacher_id,
                    $selected_term,
                    $cat_marks,
                    $exam_marks,
                    $total_marks,
                    $grade
                ]);
                $_SESSION['subject_id'] = $selected_subject_id;
                $success = "Marks saved ({$cat_marks} CAT + {$exam_marks} EXAM = {$total_marks}/100, Grade {$grade}).";
            } catch (PDOException $e) {
                $error = 'Failed to save marks. Verify that the student, subject, and term exist.';
            }
        }
    }
}

$classes = [];
try {
    $c_stmt = $pdo->query("SELECT DISTINCT class_name FROM students WHERE class_name IS NOT NULL AND class_name <> '' ORDER BY class_name ASC");
    $classes = $c_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $error = $error ?: 'Unable to load classes.';
}

if ($selected_class === '' && !empty($classes)) {
    $selected_class = (string)$classes[0];
}

$class_students = [];
if ($selected_class !== '') {
    try {
        $st_stmt = $pdo->prepare('SELECT student_id, reg_number, full_name, class_name FROM students WHERE class_name = ? ORDER BY full_name ASC');
        $st_stmt->execute([$selected_class]);
        $class_students = $st_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = $error ?: 'Unable to load students for the selected class.';
    }
}

include '../includes/header.php';
?>

<div class="container">
    <h1>Select Class &amp; Enter Student Marks</h1>
    <p class="subtitle" style="margin-bottom: 18px;">
        Teacher: <strong><?= htmlspecialchars($display_name, ENT_QUOTES, 'UTF-8') ?></strong>
        <span class="footer-sep">|</span>
        <a href="dashboard.php">Back to Dashboard</a>
        <span class="footer-sep">|</span>
        <a href="../auth/logout.php">Logout</a>
    </p>

    <?php if ($error !== ''): ?>
        <p class="error-msg"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p class="success-msg"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <div class="report-card-box" style="margin-bottom: 24px;">
        <h3>1. Choose Class</h3>
        <?php if (empty($classes)): ?>
            <p style="color: var(--text-muted);">No classes found yet. Ask an administrator to register students first.</p>
        <?php else: ?>
            <div class="nav-links" style="justify-content: flex-start;">
                <?php foreach ($classes as $cls): ?>
                    <a href="enter-marks.php?class_name=<?= urlencode($cls) ?>&amp;term=<?= urlencode($selected_term) ?>&amp;subject_id=<?= (int)$selected_subject_id ?>"
                       class="nav-pill <?= $selected_class === $cls ? 'active' : '' ?>">
                        <?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($selected_class !== ''): ?>
        <div class="report-card-box" style="margin-bottom: 24px;">
            <h3>2. Record CAT (50) &amp; EXAM (50) Marks &mdash; <?= htmlspecialchars($selected_class, ENT_QUOTES, 'UTF-8') ?></h3>

            <?php if (empty($class_students)): ?>
                <p style="color: var(--text-muted);">No students in <?= htmlspecialchars($selected_class, ENT_QUOTES, 'UTF-8') ?>.</p>
            <?php else: ?>
                <form method="POST" action="enter-marks.php" class="search-form" style="max-width: 100%;">
                    <input type="hidden" name="class_name" value="<?= htmlspecialchars($selected_class, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">
                        <label for="mark_student_id">Student:</label>
                        <select id="mark_student_id" name="student_id" required>
                            <option value=""> Select Student </option>
                            <?php foreach ($class_students as $stu): ?>
                                <option value="<?= (int)$stu['student_id'] ?>" <?= $selected_student_id === (int)$stu['student_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($stu['full_name'] . ' (' . $stu['reg_number'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mark_subject_id">Subject:</label>
                        <select id="mark_subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $sub): ?>
                                <option value="<?= (int)$sub['subject_id'] ?>" <?= $selected_subject_id === (int)$sub['subject_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sub['name'] . ' (' . $sub['code'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mark_term">Term:</label>
                        <select id="mark_term" name="term" required>
                            <option value="Term 1" <?= $selected_term === 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                            <option value="Term 2" <?= $selected_term === 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                            <option value="Term 3" <?= $selected_term === 'Term 3' ? 'selected' : '' ?>>Term 3</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="cat_marks">CAT Marks (0&ndash;50):</label>
                        <input id="cat_marks" type="number" step="0.01" min="0" max="50" name="cat_marks">
                    </div>

                    <div class="form-group">
                        <label for="exam_marks">EXAM Marks (0&ndash;50):</label>
                        <input id="exam_marks" type="number" step="0.01" min="0" max="50" name="exam_marks">
                    </div>

                    <button type="submit" name="save_marks">Save Marks</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div> <!-- End .container -->

<?php include '../includes/footer.php'; ?>