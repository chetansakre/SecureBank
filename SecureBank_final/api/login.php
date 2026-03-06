<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

verify_csrf($_POST['csrf_token'] ?? '');

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$ip       = $_SERVER['REMOTE_ADDR'];

// --- Rate limiting: max 5 attempts per IP per 15 minutes ---
$window = 15 * 60; // 15 minutes in seconds
$max_attempts = 5;

$stmt = $conn->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE ip_address=?");
$stmt->bind_param("s", $ip);
$stmt->execute();
$attempt_row = $stmt->get_result()->fetch_assoc();

if ($attempt_row) {
    $elapsed = time() - strtotime($attempt_row['last_attempt']);
    if ($elapsed > $window) {
        // Reset window
        $stmt = $conn->prepare("UPDATE login_attempts SET attempts=0, last_attempt=NOW() WHERE ip_address=?");
        $stmt->bind_param("s", $ip);
        $stmt->execute();
        $attempt_row['attempts'] = 0;
    } elseif ($attempt_row['attempts'] >= $max_attempts) {
        $wait = ceil(($window - $elapsed) / 60);
        log_activity($conn, $email, "api/login.php (rate-limited)");
        header("Location: ../public/login.php?error=rate_limited&wait=$wait");
        exit;
    }
}

// --- Constant-time user lookup to prevent timing attacks ---
// Always run password_verify even if user not found (dummy hash)
$dummy_hash = '$argon2id$v=19$m=65536,t=4,p=1$dummysaltdummysalt$dummyhashvalue00000000000000000000000000000';

$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$hash_to_verify = $user ? $user['password_hash'] : $dummy_hash;
$valid = password_verify($password, $hash_to_verify) && $user;

if ($valid) {
    // Reset login attempts on success
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE ip_address=?");
    $stmt->bind_param("s", $ip);
    $stmt->execute();

    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    session_regenerate_id(true);

    log_activity($conn, $user['username'], 'api/login.php');
    header("Location: ../public/dashboard.php");
    exit;
} else {
    // Increment attempt counter
    $stmt = $conn->prepare(
        "INSERT INTO login_attempts (ip_address, attempts, last_attempt)
         VALUES (?, 1, NOW())
         ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()"
    );
    $stmt->bind_param("s", $ip);
    $stmt->execute();

    log_activity($conn, $email, 'api/login.php (failed)');
    header("Location: ../public/login.php?error=invalid");
    exit;
}
