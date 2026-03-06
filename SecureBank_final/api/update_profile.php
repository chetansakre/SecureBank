<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

verify_csrf($_POST['csrf_token'] ?? '');

log_activity($conn, $_SESSION['username'], 'api/update_profile.php');

$email = trim($_POST['email'] ?? '');
$bio   = trim($_POST['bio'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../public/profile.php?error=invalid_email");
    exit;
}

// Limit bio length server-side (prevent huge payload storage)
if (strlen($bio) > 2000) {
    $bio = substr($bio, 0, 2000);
}

// Bio is stored as plain text - htmlspecialchars applied on output only
$stmt = $conn->prepare("UPDATE users SET email=?, bio=? WHERE id=?");
$stmt->bind_param("ssi", $email, $bio, $_SESSION['user_id']);
$stmt->execute();

header("Location: ../public/profile.php?updated=1");
exit;
