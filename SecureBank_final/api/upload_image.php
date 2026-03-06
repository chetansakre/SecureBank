<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

verify_csrf($_POST['csrf_token'] ?? '');

log_activity($conn, $_SESSION['username'], 'api/upload_image.php');

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    header("Location: ../public/profile.php?error=upload_failed");
    exit;
}

// Max file size: 2MB
if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
    header("Location: ../public/profile.php?error=file_too_large");
    exit;
}

// Verify MIME by reading actual file bytes (not trusting browser header)
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES['image']['tmp_name']);

$allowed = ['image/jpeg', 'image/png'];
if (!in_array($mime, $allowed)) {
    header("Location: ../public/profile.php?error=invalid_type");
    exit;
}

// Force extension based on detected MIME (ignore original filename entirely)
$ext      = ($mime === 'image/png') ? '.png' : '.jpg';
$filename = bin2hex(random_bytes(16)) . $ext;
$path     = "../uploads/" . $filename;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $path)) {
    header("Location: ../public/profile.php?error=upload_failed");
    exit;
}

$stmt = $conn->prepare("UPDATE users SET profile_image=? WHERE id=?");
$stmt->bind_param("si", $filename, $_SESSION['user_id']);
$stmt->execute();

header("Location: ../public/profile.php?updated=1");
exit;
