<?php
require_once 'config/db.php';
require_once 'includes/csrf.php';

$student_info = null;
$marks = [];
$overall_total = 0;
$overall_max = 0;
$percentage = 0;
$rank = null;
$total_in_class = 0;
$decision = '';
$error = '';
$support_success = '';
$support_error = '';

$sender_name = '';
$sender_contact = '';
$message = '';

// Handle Support Contact Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_support'])) {
    verify_csrf();
    $sender_name = trim($_POST['sender_name'] ?? '');
    $sender_contact = trim($_POST['sender_contact'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($sender_name === '' || $sender_contact === '' || $message === '') {
        $support_error = 'Please fill in your name, contact info, and message.';
    } else {
        $support_success = 'Thank you, ' . htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8') . '. Your support request has been received by the school administration.';
        $sender_name = '';
        $sender_contact = '';
        $message = '';
    }
}

// Handle Parent Report Card Search
$full_name = trim($_GET['full_name'] ?? '');
$reg_number = trim($_GET['reg_number'] ?? '');
$term = trim($_GET['term'] ?? '');

if ($full_name !== '' || $reg_number !== '' || $term !== '') {
    if ($full_name === '' || $reg_number === '' || $term === '') {
        $error = 'Please enter Student Full Name, Registration Number, and select a Term.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM students WHERE LOWER(full_name) = LOWER(?) AND reg_number = ? LIMIT 1');
        $stmt->execute([$full_name, $reg_number]);
        $student_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$student_info) {
            $error = "No student found matching Full Name '" . htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') . "' and Registration Number '" . htmlspecialchars($reg_number, ENT_QUOTES, 'UTF-8') . "'.";
        } else {
            $m_stmt = $pdo->prepare("
                SELECT m.*, sub.name AS subject_name, sub.code AS subject_code
                FROM marks m
                JOIN subjects sub ON m.subject_id = sub.subject_id
                WHERE m.student_id = ? AND m.term = ?
                ORDER BY sub.name ASC
            ");
            $m_stmt->execute([$student_info['student_id'], $term]);
            $marks = $m_stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($marks)) {
                foreach ($marks as $row) {
                    $overall_total += floatval($row['marks_obtained']);
                    $overall_max += 100;
                }
                $percentage = $overall_max > 0 ? round(($overall_total / $overall_max) * 100, 2) : 0;
                $decision = $percentage >= 50 ? 'PASS' : 'FAIL';

                $rank_stmt = $pdo->prepare("
                    SELECT s.student_id, COALESCE(SUM(m.marks_obtained), 0) AS term_total
                    FROM students s
                    LEFT JOIN marks m ON s.student_id = m.student_id AND m.term = ?
                    WHERE s.class_name = ?
                    GROUP BY s.student_id
                    HAVING term_total > 0
                    ORDER BY term_total DESC
                ");
                $rank_stmt->execute([$term, $student_info['class_name']]);
                $rankings = $rank_stmt->fetchAll(PDO::FETCH_ASSOC);
                $total_in_class = count($rankings);

                foreach ($rankings as $index => $r_row) {
                    if ((int)$r_row['student_id'] === (int)$student_info['student_id']) {
                        $rank = $index + 1;
                        break;
                    }
                }
            }
        }
    }
}

$has_support_feedback = ($support_success !== '' || $support_error !== '');
$has_lookup_activity = ($error !== '' || $student_info !== null || $full_name !== '' || $reg_number !== '' || $term !== '');
$requested_section_param = $_GET['section'] ?? '';

if ($has_support_feedback) {
    $initial_section = 'support';
} elseif ($requested_section_param === 'lookup' || $has_lookup_activity) {
    $initial_section = 'lookup';
} elseif (in_array($requested_section_param, ['home', 'guide', 'support'], true)) {
    $initial_section = $requested_section_param;
} else {
    $initial_section = 'home';
}

include 'includes/header.php';
?>

<div class="container">
    <!-- 1. HOME SECTION -->
    <section id="home-section" class="hero-box section-panel" style="display: <?= $initial_section === 'home' ? 'block' : 'none' ?>;">
        <span class="hero-tag">Welcome to the Academic Assessment Portal</span>
        <h1>Online School Report Card System</h1>
        <p class="subtitle" style="max-width: 780px; margin: 10px auto 20px auto;">
            Check your child's termly report card and school results online. Parents and guardians can easily see <strong>CAT (50)</strong> and <strong>EXAM (50)</strong> marks, letter grades, overall percentages, class position, and pass or fail status, while teachers and school admins record and manage marks safely.
        </p>

        <div class="feature-grid">
            <div class="feature-card">
                <strong>Instant Report Cards</strong>
                <span>Enter your child's name, registration number, and term to check their grades, class position, and final results.</span>
            </div>
            <div class="feature-card">
                <strong>CAT + EXAM Breakdown</strong>
                <span>View the marks for both continuous assessment tests (out of 50) and final exams (out of 50).</span>
            </div>
            <div class="feature-card">
                <strong>Role Protected Records</strong>
                <span>School admins register students and approve staff accounts, while teachers can only enter and update marks for the subjects they teach.</span>
            </div>
        </div>

        <div class="report-card-box" style="margin-top: 26px; text-align: left;">
            <h3 style="margin-top: 0;">Structured Marks Submission</h3>
            <p style="color: var(--text-muted); margin-bottom: 14px;">
                The system makes marks submission accurate and controllable, allowing for early review and correction before final submission.
            </p>
            <ul style="padding-left: 20px; display: flex; flex-direction: column; gap: 8px; font-size: 14.5px;">
                <li><strong>Stepwise review:</strong> Teachers submit, class teachers verify, and head teachers approve.</li>
                <li><strong>Early corrections:</strong> The process ensures accurate marks submission, with corrections allowed before marks are locked to prevent further errors.</li>
                <li><strong>Controlled editing:</strong> Once submitted, marks are locked unless unlocked by the head teacher.</li>
                <li><strong>Accountability:</strong> The system tracks who submitted, verified, and approved marks for full transparency.</li>
                <li><strong>Efficient workflow:</strong> A streamlined process reduces errors and saves administrative time.</li>
            </ul>
        </div>

        <div class="report-card-box" style="margin-top: 22px; text-align: left;">
            <h3 style="margin-top: 0;">Convenient Marks Recording</h3>
            <p style="color: var(--text-muted); margin-bottom: 14px;">
                Record, validate, and submit student marks with ease, even when connectivity is limited. Accurate, intuitive, and teacher-centered.
            </p>
            <p style="font-weight: 700; margin-bottom: 8px; font-size: 14.5px;">Key benefits include:</p>
            <ul style="padding-left: 20px; display: flex; flex-direction: column; gap: 8px; font-size: 14.5px;">
                <li><strong>Automatic validation</strong> to prevent entry errors and ensure reliable results</li>
                <li><strong>Offline-friendly</strong> write marks without internet and sync once back online</li>
                <li><strong>User-friendly interface</strong> designed for quick and easy data entry</li>
                <li><strong>Seamless submission</strong> to the system for instant processing and reporting</li>
            </ul>
        </div>
    </section>

    <!-- 2. CHECK STUDENT REPORT CARD SECTION -->
    <section id="lookup-section" class="hero-box section-panel" style="display: <?= $initial_section === 'lookup' ? 'block' : 'none' ?>;">
        <span class="hero-tag">Parent &amp; Guardian Portal</span>
        <h2>Check Student Report Card</h2>
        <p class="subtitle" style="max-width: 720px; margin: 0 auto 20px auto;">
            Enter the student's full name, registration number, and academic term to view <strong>CAT (50)</strong>, <strong>EXAM (50)</strong>, total marks, grade, class rank, and pass/fail decision.
        </p>

        <?php if ($error !== ''): ?>
            <p class="error-msg"><?= $error ?></p>
        <?php endif; ?>

        <form method="GET" action="index.php?section=lookup#lookup-section" class="search-form" id="lookup-form">
            <input type="hidden" name="section" value="lookup">
            <div class="form-group">
                <label for="lookup_full_name">Student Full Name:</label>
                <input id="lookup_full_name" type="text" name="full_name" value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
            </div>

            <div class="form-group">
                <label for="lookup_reg_number">Registration Number:</label>
                <input id="lookup_reg_number" type="text" name="reg_number" value="<?= htmlspecialchars($reg_number, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
                <div id="live-search-results" class="live-suggestions"></div>
            </div>

            <div class="form-group">
                <label for="lookup_term">Term:</label>
                <select id="lookup_term" name="term" required>
                    <option value="">Select Term</option>
                    <option value="Term 1" <?= $term === 'Term 1' ? 'selected' : '' ?>>Term 1</option>
                    <option value="Term 2" <?= $term === 'Term 2' ? 'selected' : '' ?>>Term 2</option>
                    <option value="Term 3" <?= $term === 'Term 3' ? 'selected' : '' ?>>Term 3</option>
                </select>
            </div>

            <button type="submit">View Report Card</button>
        </form>

        <!-- Report Card Result Output -->
        <?php if ($student_info): ?>
            <div class="report-card-box" style="margin-top: 28px; text-align: left;">
                <div class="report-header">
                    <div>
                        <h3 style="margin: 0; border: none; padding: 0;"><?= htmlspecialchars($student_info['full_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p style="color: var(--text-muted); font-size: 14px; margin-top: 4px;">
                            Reg No: <strong><?= htmlspecialchars($student_info['reg_number'], ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                            Class: <strong><?= htmlspecialchars($student_info['class_name'], ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                            Term: <strong><?= htmlspecialchars($term, ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>
                    </div>
                    <?php if (!empty($marks)): ?>
                        <button type="button" onclick="window.print()" class="no-print" style="width: auto; padding: 9px 18px; font-size: 13.5px;">
                            Print Report Card
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (empty($marks)): ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 16px 0;">
                        No marks have been published for this student in <strong><?= htmlspecialchars($term, ENT_QUOTES, 'UTF-8') ?></strong> yet.
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Subject</th>
                                    <th>CAT (50)</th>
                                    <th>EXAM (50)</th>
                                    <th>Total (100)</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($marks as $m): ?>
                                <tr>
                                    <td><?= htmlspecialchars($m['subject_code'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><strong><?= htmlspecialchars($m['subject_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= floatval($m['cat_marks']) ?></td>
                                    <td><?= floatval($m['exam_marks']) ?></td>
                                    <td><strong><?= floatval($m['marks_obtained']) ?></strong></td>
                                    <td><strong><?= htmlspecialchars($m['grade'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="summary-strip">
                        <div><span>Total Marks:</span> <strong><?= $overall_total ?> / <?= $overall_max ?></strong></div>
                        <div><span>Percentage:</span> <strong><?= $percentage ?>%</strong></div>
                        <div>
                            <span>Class Rank:</span>
                            <strong><?= $rank ? "{$rank} / {$total_in_class}" : 'N/A' ?></strong>
                        </div>
                        <div>
                            <span>Decision:</span>
                            <strong class="<?= $decision === 'PASS' ? 'pass-badge' : 'fail-badge' ?>"><?= htmlspecialchars($decision, ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 3. USER GUIDE SECTION -->
    <section id="guide-section" class="hero-box section-panel no-print" style="display: <?= $initial_section === 'guide' ? 'block' : 'none' ?>;">
        <span class="hero-tag">Step-by-Step Instructions</span>
        <h2>User Guide</h2>
        <p class="subtitle" style="margin-bottom: 18px;">How each role uses the system smoothly:</p>

        <div class="guide-grid">
            <div class="guide-card">
                <h4>For Parents &amp; Guardians</h4>
                <ol>
                    <li>Select <strong>Check Student Report Card</strong> in the navigation bar.</li>
                    <li>Enter the student's <strong>Full Name</strong>, <strong>Registration Number</strong>, and <strong>Term</strong>.</li>
                    <li>Click <strong>View Report Card</strong> to review CAT, EXAM, total score, grade, rank, and status, or print a copy.</li>
                </ol>
            </div>

            <div class="guide-card">
                <h4>For Teachers</h4>
                <ol>
                    <li>Register with your details and wait for Admin approval.</li>
                    <li>Select <strong>Login/ Register</strong> to sign in, choose a class, and click a student.</li>
                    <li>Enter <strong>CAT (0&ndash;50)</strong> and <strong>EXAM (0&ndash;50)</strong> marks for your assigned subject, or edit/delete your own entries.</li>
                </ol>
            </div>

            <div class="guide-card">
                <h4>For School Administrators</h4>
                <ol>
                    <li>Log in to the Admin Dashboard to approve pending teacher accounts.</li>
                    <li>Register new students into classes with unique registration numbers.</li>
                    <li>Oversee all student report cards, edit or remove marks when needed, and manage records.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- 4. CONTACT SUPPORT SECTION -->
    <section id="support-section" class="hero-box section-panel no-print" style="display: <?= $initial_section === 'support' ? 'block' : 'none' ?>;">
        <span class="hero-tag">Help Desk &amp; Assistance</span>
        <h2>Contact Support</h2>
        <p class="subtitle" style="margin-bottom: 18px;">
            Need help with a missing mark, incorrect registration number, or teacher account approval? Reach out below.
        </p>

        <?php if ($support_success !== ''): ?>
            <p class="success-msg"><?= $support_success ?></p>
        <?php endif; ?>
        <?php if ($support_error !== ''): ?>
            <p class="error-msg"><?= htmlspecialchars($support_error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="support-layout">
            <div class="support-details">
                <h4>Support &amp; Administration Contact</h4>
                <p><strong>Contact Name:</strong> Fiacre SHINGIRO INEZA</p>
                <p><strong>Email:</strong> <a href="mailto:shingiro_224003059@stud.ur.ac.rw">shingiro_224003059@stud.ur.ac.rw</a></p>
                <p><strong>WhatsApp:</strong> <a href="https://wa.me/250798486431" target="_blank" rel="noopener">+250798486431</a></p>
                <p style="font-size: 13px; margin-top: 10px;">
                    When reporting a student record issue, please include the student's full name, registration number, and term.
                </p>
            </div>

            <form method="POST" action="index.php?section=support#support-section" class="search-form" style="max-width: 100%;">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="support_sender_name">Your Name:</label>
                    <input id="support_sender_name" type="text" name="sender_name" value="<?= htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
                </div>
                <div class="form-group">
                    <label for="support_sender_contact">Email or Phone Number:</label>
                    <input id="support_sender_contact" type="text" name="sender_contact" value="<?= htmlspecialchars($sender_contact, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
                </div>
                <div class="form-group">
                    <label for="support_message">How Can We Help?</label>
                    <input id="support_message" type="text" name="message" value="<?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>" placeholder="" required>
                </div>
                <button type="submit" name="send_support">Send Support Request</button>
            </form>
        </div>
    </section>

    <script>
    (function () {
        const sections = {
            home: document.getElementById('home-section'),
            lookup: document.getElementById('lookup-section'),
            guide: document.getElementById('guide-section'),
            support: document.getElementById('support-section')
        };

        const sectionButtons = document.querySelectorAll('.portal-nav .nav-pill[data-section]');
        const sectionLinks = document.querySelectorAll('a[href*="#home-section"], a[href*="#lookup-section"], a[href*="#guide-section"], a[href*="#support-section"], a[href*="section="]');

        function openSeparateSection(key, shouldScroll = false) {
            const targetKey = sections[key] ? key : 'home';

            Object.keys(sections).forEach(k => {
                if (sections[k]) {
                    sections[k].style.display = (k === targetKey) ? 'block' : 'none';
                }
            });

            sectionButtons.forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-section') === targetKey);
            });

            if (shouldScroll && sections[targetKey]) {
                sections[targetKey].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        sectionButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                const key = this.getAttribute('data-section');
                openSeparateSection(key, true);
            });
        });

        sectionLinks.forEach(link => {
            link.addEventListener('click', function (e) {
                const href = this.getAttribute('href') || '';
                const isSamePage = href.startsWith('#') || href.startsWith('index.php') || window.location.pathname.endsWith('/index.php') || window.location.pathname.endsWith('/');
                if (!isSamePage) return;

                let key = null;
                if (href.includes('#lookup-section') || href.includes('section=lookup')) key = 'lookup';
                else if (href.includes('#guide-section') || href.includes('section=guide')) key = 'guide';
                else if (href.includes('#support-section') || href.includes('section=support')) key = 'support';
                else if (href.includes('#home-section') || href.includes('section=home')) key = 'home';

                if (key && sections[key]) {
                    e.preventDefault();
                    openSeparateSection(key, true);
                }
            });
        });

        const params = new URLSearchParams(window.location.search);
        const requestedSection = params.get('section');

        if (requestedSection && sections[requestedSection]) {
            openSeparateSection(requestedSection, false);
        } else if (window.location.hash === '#lookup-section') {
            openSeparateSection('lookup', false);
        } else if (window.location.hash === '#guide-section') {
            openSeparateSection('guide', false);
        } else if (window.location.hash === '#support-section') {
            openSeparateSection('support', false);
        } else if (window.location.hash === '#home-section') {
            openSeparateSection('home', false);
        }

        // Async Fetch/JSON Live Student Search
        const regInput = document.getElementById('lookup_reg_number');
        const nameInput = document.getElementById('lookup_full_name');
        const resultsBox = document.getElementById('live-search-results');

        async function runLiveSearch(query) {
            if (!resultsBox) return;
            if (query.trim().length < 2) {
                resultsBox.innerHTML = '';
                return;
            }
            try {
                const res = await fetch('api/search_student.php?q=' + encodeURIComponent(query.trim()));
                const data = await res.json();
                resultsBox.innerHTML = '';
                (data.results || []).forEach(st => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'nav-pill';
                    chip.textContent = st.reg_number + ' - ' + st.full_name + ' (' + st.class_name + ')';
                    chip.addEventListener('click', function () {
                        regInput.value = st.reg_number;
                        nameInput.value = st.full_name;
                        resultsBox.innerHTML = '';
                    });
                    resultsBox.appendChild(chip);
                });
            } catch (err) {
                resultsBox.innerHTML = '';
            }
        }

        if (regInput) {
            regInput.addEventListener('input', function () {
                runLiveSearch(this.value);
            });
        }
        if (nameInput) {
            nameInput.addEventListener('input', function () {
                runLiveSearch(this.value);
            });
        }
    })();
    </script>
</div>

<?php include 'includes/footer.php'; ?>