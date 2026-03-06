<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'api/search.php');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$like = "%$q%";
$stmt = $conn->prepare(
    "SELECT id, username FROM users
     WHERE (username LIKE ? OR id LIKE ?)
     AND id != ?
     LIMIT 20"
);
$stmt->bind_param("ssi", $like, $like, $_SESSION['user_id']);
$stmt->execute();

$result = $stmt->get_result();
// Return only id and username - never expose email
echo json_encode($result->fetch_all(MYSQLI_ASSOC));
