<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

verify_csrf($_POST['csrf_token'] ?? '');

log_activity($conn, $_SESSION['username'], 'api/transfer.php');

$sender   = $_SESSION['user_id'];
$receiver = intval($_POST['receiver_id'] ?? 0);
$amount   = round(floatval($_POST['amount'] ?? 0), 2);
$comment  = trim($_POST['comment'] ?? '');

// Max transfer limit
$max_transfer = 10000.00;

if ($amount <= 0 || $amount > $max_transfer) {
    header("Location: ../public/dashboard.php?error=invalid_amount");
    exit;
}

if ($sender === $receiver || $receiver === 0) {
    header("Location: ../public/dashboard.php?error=invalid_transfer");
    exit;
}

// Sanitize comment length
if (strlen($comment) > 500) {
    $comment = substr($comment, 0, 500);
}

// Verify receiver exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id=?");
$stmt->bind_param("i", $receiver);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../public/dashboard.php?error=receiver_not_found");
    exit;
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("SELECT balance FROM users WHERE id=? FOR UPDATE");
    $stmt->bind_param("i", $sender);
    $stmt->execute();
    $senderData = $stmt->get_result()->fetch_assoc();

    if ($senderData['balance'] < $amount) {
        throw new Exception("Insufficient funds");
    }

    // Prevent balance going negative (double check)
    $new_balance = $senderData['balance'] - $amount;
    if ($new_balance < 0) {
        throw new Exception("Negative balance prevented");
    }

    $stmt = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id=? AND balance >= ?");
    $stmt->bind_param("did", $amount, $sender, $amount);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) {
        throw new Exception("Balance update failed");
    }

    $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id=?");
    $stmt->bind_param("di", $amount, $receiver);
    $stmt->execute();

    $stmt = $conn->prepare(
        "INSERT INTO transactions (sender_id, receiver_id, amount, comment) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("iids", $sender, $receiver, $amount, $comment);
    $stmt->execute();

    $conn->commit();
    header("Location: ../public/dashboard.php?success=transfer");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    error_log("Transfer failed: " . $e->getMessage());
    header("Location: ../public/dashboard.php?error=transfer_failed");
    exit;
}
