<?php
session_start();

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'gbu_notice_board';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

function ensureDefaultAdmin(mysqli $conn): void
{
    $defaultUsername = 'admin';
    $defaultPassword = 'admin123';
    $defaultHash = password_hash($defaultPassword, PASSWORD_DEFAULT);
    $defaultName = 'GBU Administrator';
    $defaultGender = 'Other';
    $defaultDob = '1990-01-01';
    $defaultRole = 'admin';
    $defaultDepartment = 'Administration';

    $selectStmt = $conn->prepare('SELECT id, password FROM users WHERE username = ? AND role = ? LIMIT 1');
    $selectStmt->bind_param('ss', $defaultUsername, $defaultRole);
    $selectStmt->execute();
    $result = $selectStmt->get_result();

    if ($result->num_rows === 0) {
        $insertStmt = $conn->prepare('INSERT INTO users (name, username, gender, dob, role, department, course, rollno, current_year, password) VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, NULL, ?)');
        $insertStmt->bind_param(
            'sssssss',
            $defaultName,
            $defaultUsername,
            $defaultGender,
            $defaultDob,
            $defaultRole,
            $defaultDepartment,
            $defaultHash
        );
        $insertStmt->execute();
        return;
    }

    $adminUser = $result->fetch_assoc();
    $storedPassword = $adminUser['password'];

    if (!password_verify($defaultPassword, $storedPassword)) {
        $updateStmt = $conn->prepare('UPDATE users SET password = ?, name = ?, gender = ?, dob = ?, department = ? WHERE id = ?');
        $updateStmt->bind_param('sssssi', $defaultHash, $defaultName, $defaultGender, $defaultDob, $defaultDepartment, $adminUser['id']);
        $updateStmt->execute();
    }
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function isAdmin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function escape(mysqli $conn, string $value): string
{
    return htmlspecialchars($conn->real_escape_string(trim($value)));
}

ensureDefaultAdmin($conn);
?>
