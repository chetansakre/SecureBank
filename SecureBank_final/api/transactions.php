<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'api/transactions.php');

$id = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT t.id, t.amount, t.comment, t.created_at,
            s.username AS sender_name, s.id AS sender_id,
            r.username AS receiver_name, r.id AS receiver_id
     FROM transactions t
     JOIN users s ON t.sender_id = s.id
     JOIN users r ON t.receiver_id = r.id
     WHERE t.sender_id=? OR t.receiver_id=?
     ORDER BY t.created_at DESC"
);
$stmt->bind_param("ii", $id, $id);
$stmt->execute();

$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Sanitize comment on output - strip any HTML tags before sending to client
foreach ($rows as &$row) {
    $row['comment'] = htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8');
    $row['sender_name']   = htmlspecialchars($row['sender_name'],   ENT_QUOTES, 'UTF-8');
    $row['receiver_name'] = htmlspecialchars($row['receiver_name'], ENT_QUOTES, 'UTF-8');
}

header('Content-Type: application/json');
echo json_encode($rows);
