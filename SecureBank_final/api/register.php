<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

verify_csrf($_POST['csrf_token'] ?? '');

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../public/register.php?error=invalid_email");
    exit;
}

// Validate username
if (strlen($username) < 3 || strlen($username) > 50) {
    header("Location: ../public/register.php?error=invalid_username");
    exit;
}

// Only allow alphanumeric + underscore in username
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    header("Location: ../public/register.php?error=invalid_username_chars");
    exit;
}

// Strong password policy: min 8 chars, needs uppercase, lowercase, digit
if (strlen($password) < 8 ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password)) {
    header("Location: ../public/register.php?error=weak_password");
    exit;
}

$password_hash = password_hash($password, PASSWORD_ARGON2ID);

$stmt = $conn->prepare(
    "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)"
);
$stmt->bind_param("sss", $username, $email, $password_hash);

if ($stmt->execute()) {
    log_activity($conn, $username, 'api/register.php');
    header("Location: ../public/login.php?registered=1");
} else {
    header("Location: ../public/register.php?error=exists");
}
exit;
