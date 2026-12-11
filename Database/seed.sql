USE online_report_card_system;

INSERT IGNORE INTO subjects (subject_id, code, name) VALUES
(1, 'MTH', 'Mathematics'),
(2, 'ENG', 'English'),
(3, 'PHY', 'Physics'),
(4, 'CHE', 'Chemistry'),
(5, 'BIO', 'Biology'),
(6, 'ICT', 'Computer Science');

-- Default Admin (admin@school.com / Admin@123) and Sample Approved Teacher (teacher@school.com / Teacher@123)
INSERT IGNORE INTO users (user_id, full_name, email, password_hash, role, subject_id, status) VALUES
(1, 'System Administrator', 'admin@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'approved'),
(2, 'Jean Claude Mugabo', 'teacher@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 1, 'approved');

INSERT IGNORE INTO students (student_id, reg_number, full_name, class_name) VALUES
(1, '224003059', 'Fiacre SHINGIRO INEZA', 'Senior 3'),
(2, '224003060', 'Aline Uwase', 'Senior 3'),
(3, '224003061', 'Eric Ndayisaba', 'Senior 2'),
(4, '224003062', 'Clarisse Mukamana', 'Senior 2');

INSERT IGNORE INTO marks (mark_id, student_id, subject_id, teacher_id, term, cat_marks, exam_marks, marks_obtained, grade) VALUES
(1, 1, 1, 2, 'Term 1', 44.00, 46.00, 90.00, 'A'),
(2, 2, 1, 2, 'Term 1', 38.00, 40.00, 78.00, 'B');