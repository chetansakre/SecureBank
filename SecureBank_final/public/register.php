<?php
require_once "../config/session.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }

$errors = [
    'invalid_email'          => 'Invalid email address.',
    'invalid_username'       => 'Username must be 3–50 characters.',
    'invalid_username_chars' => 'Username can only contain letters, numbers and underscores.',
    'weak_password'          => 'Password must be at least 8 characters with uppercase, lowercase, and a number.',
    'exists'                 => 'Username or email already taken.',
];
$err = $errors[$_GET['error'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SecureBank – Register</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container-sm">
  <div class="auth-logo">🏦 SecureBank</div>
  <div class="card">
    <h2>Create Account</h2>
    <?php if ($err): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>
    <form action="../api/register.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+">
      <p class="form-hint">Letters, numbers and underscores only.</p>
      <label for="email">Email</label>
      <input type="email" name="email" id="email" required>
      <label for="password">Password</label>
      <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password">
      <p class="form-hint">Min 8 characters with uppercase, lowercase and a number.</p>
      <button type="submit" class="btn btn-success btn-full">Register</button>
    </form>
  </div>
  <p class="auth-footer"><a href="login.php">Already have an account? Login</a></p>
  <p class="auth-footer meta">New accounts receive ₹100.00</p>
</div>
</body>
</html>
