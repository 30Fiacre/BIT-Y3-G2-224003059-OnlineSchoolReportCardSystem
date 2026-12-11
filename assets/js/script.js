document.addEventListener('DOMContentLoaded', function () {
    
    // 1. Validate Marks Form (Ensure marks are between 0 and 100)
    const marksForm = document.querySelector('form[action="enter-marks.php"]');
    if (marksForm) {
        marksForm.addEventListener('submit', function (e) {
            const marksInput = document.querySelector('input[name="marks_obtained"]');
            if (marksInput) {
                const marks = parseFloat(marksInput.value);
                if (marks < 0 || marks > 100) {
                    alert('Error: Marks obtained must be between 0 and 100.');
                    e.preventDefault(); // Stop form submission
                }
            }
        });
    }

    // 2. Validate Student Registration Form (Basic check)
    const studentForm = document.querySelector('form[action="add-student.php"]');
    if (studentForm) {
        studentForm.addEventListener('submit', function (e) {
            const regNumber = document.querySelector('input[name="reg_number"]').value.trim();
            if (regNumber.length < 3) {
                alert('Please enter a valid registration number.');
                e.preventDefault();
            }
        });
    }

    // 3. Confirm before logging out or performing sensitive actions
    const logoutBtn = document.querySelector('a[href*="logout.php"]');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to log out?')) {
                e.preventDefault();
            }
        });
    }
});