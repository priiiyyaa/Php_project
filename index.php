<?php
require_once 'db.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginRole = $_POST['login_role'] ?? '';
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '' || $loginRole === '') {
        $message = 'Please fill in all login fields.';
    } else {
        $stmt = $conn->prepare('SELECT id, name, username, password, role FROM users WHERE username = ? AND role = ? LIMIT 1');
        $stmt->bind_param('ss', $identifier, $loginRole);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header('Location: dashboard.php');
                exit;
            }
        }

        $message = 'Invalid username, password, or role.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GBU Notice Board Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-wrapper">
        <section class="auth-card">
            <div class="brand-block">
                <p class="eyebrow">Gautam Buddha University</p>
                <h1>Online Notice Board Management System</h1>
                <p class="subtext">Secure login for admin, teachers, and students.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <label>
                    <span>Login As</span>
                    <select name="login_role" required>
                        <option value="">Select role</option>
                        <option value="admin">Admin</option>
                        <option value="teacher">Teacher</option>
                        <option value="student">Student</option>
                    </select>
                </label>

                <label>
                    <span>Username</span>
                    <input type="text" name="identifier" placeholder="Enter username" required>
                </label>

                <label>
                    <span>Password</span>
                    <input type="password" name="password" placeholder="Enter password" required>
                </label>

                <button type="submit" class="btn btn-primary">Login</button>
            </form>

            <p class="switch-link">
                New user?
                <a href="register.php">Register here</a>
            </p>

            <div class="demo-box">
                <strong>Default Admin Login</strong>
                <p>Username: <code>admin</code></p>
                <p>Password: <code>admin123</code></p>
            </div>
        </section>
    </main>
</body>
</html>
