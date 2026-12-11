<?php
require_once '../config/db.php';
require_once '../includes/csrf.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: ../auth/login.php');
    exit;
}

$teacher_id = (int)$_SESSION['user_id'];
$error_msg = '';
$success_msg = '';

$tStmt = $pdo->prepare("
    SELECT u.user_id, u.full_name, u.status, u.subject_id, sub.name AS subject_name, sub.code AS subject_code
    FROM users u
    LEFT JOIN subjects sub ON u.subject_id = sub.subject_id
    WHERE u.user_id = ? AND u.role = 'teacher'
    LIMIT 1
");
$tStmt->execute([$teacher_id]);
$teacher = $tStmt->fetch();

if (!$teacher || $teacher['status'] !== 'approved') {
    header('Location: ../auth/logout.php');
    exit;
}

$assigned_subject_id = $teacher['subject_id'] !== null ? (int)$teacher['subject_id'] : 0;
$assigned_subject_label = $teacher['subject_name']
    ? $teacher['subject_name'] . ' (' . $teacher['subject_code'] . ')'
    : 'Unassigned';

function compute_grade(float $total): string {
    if ($total >= 80) return 'A';
    if ($total >= 70) return 'B';
    if ($total >= 60) return 'C';
    if ($total >= 50) return 'D';
    return 'F';
}

// Handle Delete Mark (restricted to assigned subject and this teacher)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_mark_id'])) {
    verify_csrf();
    $mark_id = intval($_POST['delete_mark_id']);
    if ($assigned_subject_id <= 0) {
        $error_msg = 'No subject is assigned to your account.';
    } elseif ($mark_id > 0) {
        $del = $pdo->prepare('DELETE FROM marks WHERE mark_id = ? AND subject_id = ? AND teacher_id = ?');
        $del->execute([$mark_id, $assigned_subject_id, $teacher_id]);
        if ($del->rowCount() > 0) {
            $success_msg = 'Mark record deleted.';
        } else {
            $error_msg = 'Unable to delete mark record.';
        }
    }
}

// Handle Save / Update Marks (CAT 0-50 + EXAM 0-50, strictly for assigned subject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    verify_csrf();
    $student_id = intval($_POST['student_id'] ?? 0);
    $submitted_subject_id = intval($_POST['subject_id'] ?? 0);
    $term = trim($_POST['term'] ?? '');
    $cat_raw = $_POST['cat_marks'] ?? '';
    $exam_raw = $_POST['exam_marks'] ?? '';

    if ($assigned_subject_id <= 0) {
        $error_msg = 'You do not have an assigned subject. Contact the administrator.';
    } elseif ($submitted_subject_id !== $assigned_subject_id) {
        $error_msg = 'Access denied: you can only enter or update marks for your assigned subject (' . htmlspecialchars($assigned_subject_label, ENT_QUOTES, 'UTF-8') . ').';
    } elseif ($student_id <= 0 || !in_array($term, ['Term 1', 'Term 2', 'Term 3'], true)) {
        $error_msg = 'Please select a valid student and term.';
    } elseif (!is_numeric($cat_raw) || !is_numeric($exam_raw)) {
        $error_msg = 'CAT and EXAM marks must be numeric values.';
    } else {
        $cat = (float)$cat_raw;
        $exam = (float)$exam_raw;

        if ($cat < 0 || $cat > 50 || $exam < 0 || $exam > 50) {
            $error_msg = 'CAT marks must be between 0 and 50, and EXAM marks must be between 0 and 50.';
        } else {
            $total = round($cat + $exam, 2);
            $grade = compute_grade($total);

            $upsert = $pdo->prepare("
                INSERT INTO marks (student_id, subject_id, teacher_id, term, cat_marks, exam_marks, marks_obtained, grade)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    teacher_id = VALUES(teacher_id),
                    cat_marks = VALUES(cat_marks),
                    exam_marks = VALUES(exam_marks),
                    marks_obtained = VALUES(marks_obtained),
                    grade = VALUES(grade)
            ");
            $upsert->execute([$student_id, $assigned_subject_id, $teacher_id, $term, $cat, $exam, $total, $grade]);
            $success_msg = 'Marks saved (' . $cat . ' CAT + ' . $exam . ' EXAM = ' . $total . '/100, Grade ' . $grade . ').';
        }
    }
}

$classes = $pdo->query('SELECT DISTINCT class_name FROM students ORDER BY class_name ASC')->fetchAll(PDO::FETCH_COLUMN);
$selected_class = trim($_GET['class'] ?? ($classes[0] ?? ''));
$selected_student_id = intval($_GET['student_id'] ?? 0);
$selected_term = in_array($_GET['term'] ?? '', ['Term 1', 'Term 2', 'Term 3'], true) ? $_GET['term'] : 'Term 1';

$students_in_class = [];
if ($selected_class !== '') {
    $stStmt = $pdo->prepare('SELECT student_id, reg_number, full_name, class_name FROM students WHERE class_name = ? ORDER BY full_name ASC');
    $stStmt->execute([$selected_class]);
    $students_in_class = $stStmt->fetchAll();
}

$teacher_marks = [];
if ($assigned_subject_id > 0) {
    $tmStmt = $pdo->prepare("
        SELECT m.mark_id, m.term, m.cat_marks, m.exam_marks, m.marks_obtained, m.grade,
               s.reg_number, s.full_name AS student_name, s.class_name
        FROM marks m
        JOIN students s ON m.student_id = s.student_id
        WHERE m.subject_id = ? AND m.teacher_id = ?
        ORDER BY s.class_name ASC, s.full_name ASC, m.term ASC
    ");
    $tmStmt->execute([$assigned_subject_id, $teacher_id]);
    $teacher_marks = $tmStmt->fetchAll();
}

include '../includes/header.php';
?>

<div class="container">
    <div class="report-header">
        <div>
            <h1 style="text-align: left; margin-bottom: 4px;">Teacher Dashboard</h1>
            <p class="subtitle" style="text-align: left; margin-bottom: 0;">
                <strong><?= htmlspecialchars($teacher['full_name'], ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                Assigned Subject: <strong><?= htmlspecialchars($assigned_subject_label, ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
        </div>
        <div class="nav-links no-print">
            <a href="../index.php" class="nav-pill">Portal Home</a>
            <a href="../auth/logout.php" class="nav-pill nav-outline">Logout</a>
        </div>
    </div>

    <?php if ($error_msg !== ''): ?>
        <p class="error-msg"><?= htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($success_msg !== ''): ?>
        <p class="success-msg"><?= htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($assigned_subject_id <= 0): ?>
        <p class="error-msg">No subject is assigned to your account yet. Please contact the school administrator.</p>
    <?php else: ?>
        <div class="hero-box" style="margin-bottom: 24px; text-align: left;">
            <h3>Enter / Update Marks (<?= htmlspecialchars($assigned_subject_label, ENT_QUOTES, 'UTF-8') ?>)</h3>

            <form method="GET" class="search-form" style="max-width: 100%; margin-bottom: 18px;">
                <div class="form-group">
                    <label for="class">Select Class:</label>
                    <select id="class" name="class" onchange="this.form.submit()">
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>" <?= $selected_class === $cls ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <form method="POST" class="search-form" style="max-width: 100%;" id="marks-form">
                <?= csrf_field() ?>
                <input type="hidden" name="subject_id" value="<?= $assigned_subject_id ?>">

                <div class="form-group">
                    <label for="student_id">Student (<?= htmlspecialchars($selected_class, ENT_QUOTES, 'UTF-8') ?>):</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students_in_class as $st): ?>
                            <option value="<?= (int)$st['student_id'] ?>" <?= $selected_student_id === (int)$st['student_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st['full_name'] . ' (' . $st['reg_number'] . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="term">Term:</label>
                    <select id="term" name="term" required>
                        <option value="Term 1" <?= $selected_term === 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                        <option value="Term 2" <?= $selected_term === 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                        <option value="Term 3" <?= $selected_term === 'Term 3' ? 'selected' : '' ?>>Term 3</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cat_marks">CAT Marks (0 - 50):</label>
                    <input id="cat_marks" type="number" step="0.5" min="0" max="50" name="cat_marks" required>
                </div>

                <div class="form-group">
                    <label for="exam_marks">EXAM Marks (0 - 50):</label>
                    <input id="exam_marks" type="number" step="0.5" min="0" max="50" name="exam_marks" required>
                </div>

                <button type="submit" name="save_marks">Save Marks</button>
            </form>
        </div>

        <h3>Recorded Marks — <?= htmlspecialchars($assigned_subject_label, ENT_QUOTES, 'UTF-8') ?></h3>
        <?php if (empty($teacher_marks)): ?>
            <p style="color: var(--text-muted);">No marks recorded yet for your assigned subject.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Reg No</th>
                            <th>Class</th>
                            <th>Term</th>
                            <th>CAT (50)</th>
                            <th>EXAM (50)</th>
                            <th>Total (100)</th>
                            <th>Grade</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teacher_marks as $tm): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($tm['student_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars($tm['reg_number'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($tm['class_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($tm['term'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= floatval($tm['cat_marks']) ?></td>
                                <td><?= floatval($tm['exam_marks']) ?></td>
                                <td><strong><?= floatval($tm['marks_obtained']) ?></strong></td>
                                <td><strong><?= htmlspecialchars($tm['grade'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="delete_mark_id" value="<?= (int)$tm['mark_id'] ?>">
                                        <button type="submit" class="nav-pill" onclick="return confirm('Delete this mark entry?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
const marksForm = document.getElementById('marks-form');
if (marksForm) {
    marksForm.addEventListener('submit', function (e) {
        const cat = parseFloat(document.getElementById('cat_marks').value);
        const exam = parseFloat(document.getElementById('exam_marks').value);
        if (isNaN(cat) || cat < 0 || cat > 50 || isNaN(exam) || exam < 0 || exam > 50) {
            e.preventDefault();
            alert('CAT and EXAM marks must each be between 0 and 50.');
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>