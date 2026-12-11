<?php
require_once '../config/db.php';
require_once '../includes/csrf.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$success_msg = '';
$error_msg = '';

$reg_number = '';
$full_name = '';
$class_name = '';
$edit_student = null;

// Handle Teacher Approval / Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['teacher_action'], $_POST['user_id'])) {
    verify_csrf();
    $target_user_id = intval($_POST['user_id']);
    $action = $_POST['teacher_action'];

    if ($target_user_id > 0 && in_array($action, ['approved', 'rejected'], true)) {
        try {
            $u_stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ? AND role = 'teacher'");
            $u_stmt->execute([$action, $target_user_id]);
            $success_msg = 'Teacher account status updated to ' . strtoupper($action) . '.';
        } catch (PDOException $e) {
            $error_msg = 'Could not update teacher status: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Handle Create Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    verify_csrf();
    $reg_number = trim($_POST['reg_number'] ?? '');
    $full_name  = trim($_POST['full_name'] ?? '');
    $class_name = trim($_POST['class_name'] ?? '');

    if ($reg_number === '' || $full_name === '' || $class_name === '') {
        $error_msg = 'Please fill in Registration Number, Student Full Name, and Class Name.';
    } else {
        try {
            $check_stmt = $pdo->prepare('SELECT student_id FROM students WHERE reg_number = ? LIMIT 1');
            $check_stmt->execute([$reg_number]);

            if ($check_stmt->fetch()) {
                $error_msg = 'A student with Registration Number "' . htmlspecialchars($reg_number, ENT_QUOTES, 'UTF-8') . '" is already registered.';
            } else {
                $ins_stmt = $pdo->prepare('INSERT INTO students (reg_number, full_name, class_name) VALUES (?, ?, ?)');
                $ins_stmt->execute([$reg_number, $full_name, $class_name]);
                $success_msg = 'Student "' . htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') . '" added to class "' . htmlspecialchars($class_name, ENT_QUOTES, 'UTF-8') . '".';
                $reg_number = '';
                $full_name = '';
                $class_name = '';
            }
        } catch (PDOException $e) {
            $error_msg = 'Could not register student: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Handle Update Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
    verify_csrf();
    $sid = intval($_POST['student_id'] ?? 0);
    $u_reg = trim($_POST['reg_number'] ?? '');
    $u_name = trim($_POST['full_name'] ?? '');
    $u_cls = trim($_POST['class_name'] ?? '');

    if ($sid <= 0 || $u_reg === '' || $u_name === '' || $u_cls === '') {
        $error_msg = 'All student fields are required for updating.';
    } else {
        try {
            $dup = $pdo->prepare('SELECT student_id FROM students WHERE reg_number = ? AND student_id <> ? LIMIT 1');
            $dup->execute([$u_reg, $sid]);
            if ($dup->fetch()) {
                $error_msg = 'Another student already uses that registration number.';
            } else {
                $upd = $pdo->prepare('UPDATE students SET reg_number = ?, full_name = ?, class_name = ? WHERE student_id = ?');
                $upd->execute([$u_reg, $u_name, $u_cls, $sid]);
                $success_msg = 'Student record updated.';
            }
        } catch (PDOException $e) {
            $error_msg = 'Could not update student: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Handle Delete Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student_id'])) {
    verify_csrf();
    $sid = intval($_POST['delete_student_id']);
    if ($sid > 0) {
        try {
            $del = $pdo->prepare('DELETE FROM students WHERE student_id = ?');
            $del->execute([$sid]);
            $success_msg = 'Student record deleted.';
        } catch (PDOException $e) {
            $error_msg = 'Could not delete student: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Handle Subject Create & Delete (Full CRUD support)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject'])) {
    verify_csrf();
    $sub_code = strtoupper(trim($_POST['subject_code'] ?? ''));
    $sub_name = trim($_POST['subject_name'] ?? '');
    if ($sub_code === '' || $sub_name === '') {
        $error_msg = 'Please enter both Subject Code and Subject Name.';
    } else {
        try {
            $insSub = $pdo->prepare('INSERT INTO subjects (code, name) VALUES (?, ?)');
            $insSub->execute([$sub_code, $sub_name]);
            $success_msg = 'Subject "' . htmlspecialchars($sub_name, ENT_QUOTES, 'UTF-8') . '" added.';
        } catch (PDOException $e) {
            $error_msg = 'Could not add subject: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_subject_id'])) {
    verify_csrf();
    $sub_id = intval($_POST['delete_subject_id']);
    if ($sub_id > 0) {
        try {
            $delSub = $pdo->prepare('DELETE FROM subjects WHERE subject_id = ?');
            $delSub->execute([$sub_id]);
            $success_msg = 'Subject deleted.';
        } catch (PDOException $e) {
            $error_msg = 'Could not delete subject: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (isset($_GET['edit_student_id'])) {
    $esid = intval($_GET['edit_student_id']);
    if ($esid > 0) {
        $esStmt = $pdo->prepare('SELECT student_id, reg_number, full_name, class_name FROM students WHERE student_id = ? LIMIT 1');
        $esStmt->execute([$esid]);
        $edit_student = $esStmt->fetch();
    }
}

// Fetch Teachers
$teachers = $pdo->query("
    SELECT u.user_id, u.full_name, u.email, u.status, sub.name AS subject_name
    FROM users u
    LEFT JOIN subjects sub ON u.subject_id = sub.subject_id
    WHERE u.role = 'teacher'
    ORDER BY u.user_id DESC
")->fetchAll();

// Fetch Subjects
$subjects_list = $pdo->query('SELECT subject_id, code, name FROM subjects ORDER BY name ASC')->fetchAll();

// Fetch Registered Students Grouped by Class
$students_by_class = [];
$all_students = $pdo->query('SELECT student_id, reg_number, full_name, class_name FROM students ORDER BY class_name ASC, full_name ASC')->fetchAll();
$total_students = count($all_students);

foreach ($all_students as $st) {
    $cls = trim($st['class_name'] ?? '') !== '' ? trim($st['class_name']) : 'Unassigned';
    if (!isset($students_by_class[$cls])) {
        $students_by_class[$cls] = [];
    }
    $students_by_class[$cls][] = $st;
}

$selected_class = trim($_GET['class'] ?? '');
if ($selected_class !== '' && !isset($students_by_class[$selected_class])) {
    $selected_class = '';
}

include '../includes/header.php';
?>

<div class="container">
    <div style="text-align: center; margin-bottom: 24px;">
        <h1 style="margin-bottom: 6px;">Admin Dashboard</h1>
        <p class="subtitle" style="margin-bottom: 0;">
            Welcome, <strong><?= htmlspecialchars($_SESSION['email'] ?? 'admin@school.com', ENT_QUOTES, 'UTF-8') ?></strong> |
            <a href="../auth/logout.php">Logout</a>
        </p>
    </div>

    <?php if ($success_msg !== ''): ?>
        <p class="success-msg"><?= $success_msg ?></p>
    <?php endif; ?>
    <?php if ($error_msg !== ''): ?>
        <p class="error-msg"><?= $error_msg ?></p>
    <?php endif; ?>

    <!-- Teacher Accounts Section -->
    <h3>Teacher Accounts (<?= count($teachers) ?>)</h3>
    <?php if (empty($teachers)): ?>
        <p style="color: var(--text-muted); margin-bottom: 24px;">No teacher accounts found yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teachers as $t): ?>
                        <?php $status_val = strtolower($t['status'] ?? 'pending'); ?>
                        <tr>
                            <td><?= intval($t['user_id']) ?></td>
                            <td><?= htmlspecialchars($t['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($t['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($t['subject_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><strong><?= htmlspecialchars(strtoupper($status_val), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td>
                                <form method="POST" style="display: inline-flex; gap: 8px; align-items: center;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= intval($t['user_id']) ?>">
                                    <button type="submit" name="teacher_action" value="approved" class="nav-pill" style="background: #c2410c; color: #ffffff; border-color: #9a3412;">Approve</button>
                                    <button type="submit" name="teacher_action" value="rejected" class="nav-pill" style="background: #ffffff; color: #18181b; border-color: #d6cbb8;">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Edit Student Form (when editing) -->
    <?php if ($edit_student): ?>
        <h3>Edit Student</h3>
        <form method="POST" class="search-form" style="max-width: 100%; margin-bottom: 30px;">
            <?= csrf_field() ?>
            <input type="hidden" name="student_id" value="<?= (int)$edit_student['student_id'] ?>">
            <div class="form-group">
                <label for="edit_reg_number">Registration Number:</label>
                <input id="edit_reg_number" type="text" name="reg_number" value="<?= htmlspecialchars($edit_student['reg_number'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_full_name">Student Full Name:</label>
                <input id="edit_full_name" type="text" name="full_name" value="<?= htmlspecialchars($edit_student['full_name'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_class_name">Class Name:</label>
                <input id="edit_class_name" type="text" name="class_name" value="<?= htmlspecialchars($edit_student['class_name'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="submit" name="update_student">Update Student</button>
                <a href="dashboard.php" class="nav-pill">Cancel</a>
            </div>
        </form>
    <?php endif; ?>

    <!-- Register Student Section -->
    <h3>Register Student</h3>
    <form method="POST" class="search-form" style="max-width: 100%; margin-bottom: 30px;">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="reg_number">Registration Number:</label>
            <input id="reg_number" type="text" name="reg_number" value="<?= htmlspecialchars($reg_number, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
        </div>

        <div class="form-group">
            <label for="full_name">Student Full Name:</label>
            <input id="full_name" type="text" name="full_name" value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
        </div>

        <div class="form-group">
            <label for="class_name">Class Name:</label>
            <input id="class_name" type="text" name="class_name" value="<?= htmlspecialchars($class_name, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
        </div>

        <button type="submit" name="add_student">Add Student</button>
    </form>

    <!-- Registered Students Separated by Class (Full CRUD) -->
    <h3>Registered Students (<?= intval($total_students) ?> Total)</h3>
    <?php if (empty($students_by_class)): ?>
        <p style="color: var(--text-muted);">No students registered yet.</p>
    <?php else: ?>
        <p style="margin-bottom: 14px; font-weight: 700;">Click a class to view its registered students:</p>
        <div class="nav-links" style="margin-bottom: 20px;">
            <?php foreach ($students_by_class as $cls_name => $cls_students): ?>
                <?php
                    $is_active_cls = ($selected_class === $cls_name);
                    $cls_query = urlencode($cls_name);
                ?>
                <a href="dashboard.php?class=<?= $cls_query ?>#class-students-table"
                   class="nav-pill class-filter-btn <?= $is_active_cls ? 'active' : '' ?>"
                   data-class-key="<?= htmlspecialchars($cls_name, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($cls_name, ENT_QUOTES, 'UTF-8') ?> (<?= count($cls_students) ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <div id="class-students-table">
            <?php foreach ($students_by_class as $cls_name => $cls_students): ?>
                <?php $show_group = ($selected_class === $cls_name); ?>
                <div class="class-student-group"
                     data-class-group="<?= htmlspecialchars($cls_name, ENT_QUOTES, 'UTF-8') ?>"
                     style="display: <?= $show_group ? 'block' : 'none' ?>;">
                    <h4 style="margin-bottom: 10px;"><?= htmlspecialchars($cls_name, ENT_QUOTES, 'UTF-8') ?> (<?= count($cls_students) ?>)</h4>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Registration Number</th>
                                    <th>Student Full Name</th>
                                    <th>Class Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cls_students as $idx => $st): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td><strong><?= htmlspecialchars($st['reg_number'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                        <td><?= htmlspecialchars($st['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($st['class_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <a href="dashboard.php?class=<?= urlencode($cls_name) ?>&edit_student_id=<?= (int)$st['student_id'] ?>" class="nav-pill">Edit</a>
                                            <form method="POST" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="delete_student_id" value="<?= (int)$st['student_id'] ?>">
                                                <button type="submit" class="nav-pill" onclick="return confirm('Delete this student and their marks?');">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Subjects Management -->
    <h3>Manage Subjects (<?= count($subjects_list) ?>)</h3>
    <form method="POST" class="search-form" style="max-width: 100%; margin-bottom: 18px;">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="subject_code">Subject Code:</label>
            <input id="subject_code" type="text" name="subject_code" required>
        </div>
        <div class="form-group">
            <label for="subject_name">Subject Name:</label>
            <input id="subject_name" type="text" name="subject_name" required>
        </div>
        <button type="submit" name="add_subject">Add Subject</button>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Subject Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects_list as $sub): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($sub['code'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($sub['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_subject_id" value="<?= (int)$sub['subject_id'] ?>">
                                <button type="submit" class="nav-pill" onclick="return confirm('Delete this subject?');">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const buttons = document.querySelectorAll('.class-filter-btn');
    const groups = document.querySelectorAll('.class-student-group');
    if (!buttons.length || !groups.length) return;

    function selectClass(className) {
        buttons.forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-class-key') === className);
        });
        groups.forEach(grp => {
            grp.style.display = (grp.getAttribute('data-class-group') === className) ? 'block' : 'none';
        });
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            const className = this.getAttribute('data-class-key');
            if (!className) return;
            e.preventDefault();
            selectClass(className);
            if (history && history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('class', className);
                url.hash = 'class-students-table';
                history.replaceState(null, '', url.toString());
            }
        });
    });
})();
</script>

<?php include '../includes/footer.php'; ?>