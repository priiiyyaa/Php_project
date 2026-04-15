<?php
require_once 'db.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $usernameInput = trim($_POST['username'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $rollno = trim($_POST['rollno'] ?? '');
    $currentYear = trim($_POST['current_year'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $usernameInput === '' || $gender === '' || $dob === '' || $role === '' || $password === '' || $confirmPassword === '') {
        $message = 'Please complete all required fields.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } elseif ($role === 'teacher' && $department === '') {
        $message = 'Department is required for teachers.';
    } elseif ($role === 'student' && ($course === '' || $rollno === '' || $currentYear === '')) {
        $message = 'Course, roll number, and current year are required for students.';
    } else {
        $checkStmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $checkStmt->bind_param('s', $usernameInput);
        $checkStmt->execute();
        $existing = $checkStmt->get_result();

        if ($existing->num_rows > 0) {
            $message = 'Username already exists. Please choose another.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $conn->prepare('INSERT INTO users (name, username, gender, dob, role, department, course, rollno, current_year, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insertStmt->bind_param(
                'ssssssssss',
                $name,
                $usernameInput,
                $gender,
                $dob,
                $role,
                $department,
                $course,
                $rollno,
                $currentYear,
                $hashedPassword
            );

            if ($insertStmt->execute()) {
                $message = 'Registration successful. Please login now.';
                $messageType = 'success';
            } else {
                $message = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | GBU Notice Board</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-wrapper">
        <section class="auth-card auth-card-wide">
            <div class="brand-block">
                <p class="eyebrow">Gautam Buddha University</p>
                <h1>User Registration</h1>
                <p class="subtext">Create a teacher or student account to access the notice board.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form grid-form" id="registrationForm">
                <label>
                    <span>Full Name</span>
                    <input type="text" name="name" required>
                </label>

                <label>
                    <span>Username</span>
                    <input type="text" name="username" required>
                </label>

                <label>
                    <span>Gender</span>
                    <select name="gender" required>
                        <option value="">Select gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </label>

                <label>
                    <span>Date of Birth</span>
                    <input type="date" name="dob" required>
                </label>

                <label>
                    <span>Register As</span>
                    <select name="role" id="roleSelector" required>
                        <option value="">Select role</option>
                        <option value="teacher">Teacher</option>
                        <option value="student">Student</option>
                    </select>
                </label>

                <label>
                    <span>Password</span>
                    <input type="password" name="password" required>
                </label>

                <label>
                    <span>Confirm Password</span>
                    <input type="password" name="confirm_password" required>
                </label>

                <div class="role-fields teacher-fields hidden">
                    <label>
                        <span>Department</span>
                        <input type="text" name="department" id="departmentField">
                    </label>
                </div>

                <div class="role-fields student-fields hidden">
                    <label>
                        <span>Course</span>
                        <input type="text" name="course" id="courseField">
                    </label>

                    <label>
                        <span>Roll Number</span>
                        <input type="text" name="rollno" id="rollnoField">
                    </label>

                    <label>
                        <span>Current Year</span>
                        <select name="current_year" id="yearField">
                            <option value="">Select year</option>
                            <option value="1st Year">1st Year</option>
                            <option value="2nd Year">2nd Year</option>
                            <option value="3rd Year">3rd Year</option>
                            <option value="4th Year">4th Year</option>
                            <option value="5th Year">5th Year</option>
                        </select>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary full-width">Register</button>
            </form>

            <p class="switch-link">
                Already have an account?
                <a href="index.php">Back to login</a>
            </p>
        </section>
    </main>

    <script src="assets/js/app.js"></script>
</body>
</html>
