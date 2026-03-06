<?php
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/db.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'public/view_profile.php');

$uid = intval($_GET['id'] ?? 0);
if ($uid === 0) { header("Location: dashboard.php"); exit; }

$stmt = $conn->prepare("SELECT id, username, bio, profile_image FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) { echo "User not found."; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SecureBank – <?= htmlspecialchars($user['username']) ?>'s Profile</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
  <span class="brand">🏦 SecureBank</span>
  <div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="logout.php" class="danger">Logout</a>
  </div>
</nav>

<div class="container" style="max-width:520px">
  <div class="card">
    <h2><?= htmlspecialchars($user['username']) ?>'s Profile</h2>
    <p class="meta" style="margin-bottom:16px">User ID: <strong><?= $user['id'] ?></strong></p>

    <?php if ($user['profile_image']): ?>
      <img src="../uploads/<?= htmlspecialchars($user['profile_image']) ?>" class="profile-img" alt="Profile">
    <?php else: ?>
      <div class="profile-placeholder">👤</div>
    <?php endif; ?>

    <p><strong>Bio:</strong></p>
    <p style="line-height:1.6; margin-top:6px">
      <?= nl2br(htmlspecialchars($user['bio'] ?? 'No bio provided.')) ?>
    </p>

    <?php if ($uid !== $_SESSION['user_id']): ?>
      <p style="margin-top:20px">
        <a href="dashboard.php?prefill_receiver=<?= $uid ?>" class="btn btn-success btn-sm">Send Money to <?= htmlspecialchars($user['username']) ?></a>
      </p>
    <?php endif; ?>

    <p style="margin-top:16px"><a href="dashboard.php">← Back to Dashboard</a></p>
  </div>
</div>
</body>
</html>
