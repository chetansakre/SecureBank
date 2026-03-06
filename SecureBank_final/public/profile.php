<?php
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'public/profile.php');

$stmt = $conn->prepare("SELECT id, username, email, bio, profile_image FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SecureBank – My Profile</title>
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

<div class="container" style="max-width:600px">

  <?php if ($_GET['updated'] ?? ''): ?>
    <div class="alert alert-success">Profile updated successfully.</div>
  <?php endif; ?>

  <div class="card">
    <h2>My Profile</h2>
    <p class="meta" style="margin-bottom:16px">
      User ID: <strong><?= $user['id'] ?></strong> &nbsp;·&nbsp;
      Username: <strong><?= htmlspecialchars($user['username']) ?></strong>
    </p>

    <?php if ($user['profile_image']): ?>
      <img src="../uploads/<?= htmlspecialchars($user['profile_image']) ?>" class="profile-img" alt="Profile">
    <?php else: ?>
      <div class="profile-placeholder">👤</div>
    <?php endif; ?>

    <form action="../api/update_profile.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <label for="email">Email</label>
      <input type="email" name="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" required>
      <label for="bio">Biography</label>
      <textarea name="bio" id="bio" placeholder="Tell others about yourself…"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
      <button type="submit" class="btn btn-primary">Update Profile</button>
    </form>
  </div>

  <div class="card">
    <h2>Change Profile Image</h2>
    <form action="../api/upload_image.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <label for="image">Image File</label>
      <input type="file" name="image" id="image" accept="image/jpeg,image/png" required>
      <p class="form-hint">JPEG or PNG only.</p>
      <button type="submit" class="btn btn-secondary">Upload Image</button>
    </form>
  </div>

</div>
</body>
</html>
