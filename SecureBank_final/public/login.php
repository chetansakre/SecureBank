<?php
require_once "../config/session.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }

$error = $_GET['error'] ?? '';
$registered = $_GET['registered'] ?? '';
$wait = intval($_GET['wait'] ?? 0);

$error_msgs = [
    'invalid'      => 'Invalid email or password.',
    'rate_limited' => "Too many failed attempts. Please wait {$wait} minute(s).",
];
$err_text = $error_msgs[$error] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SecureBank – Login</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container-sm">
  <div class="auth-logo">🏦 SecureBank</div>
  <div class="card">
    <h2>Login</h2>
    <?php if ($registered): ?>
      <div class="alert alert-success">Registration successful! Please log in.</div>
    <?php endif; ?>
    <?php if ($err_text): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($err_text) ?></div>
    <?php endif; ?>
    <form action="../api/login.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <label for="email">Email</label>
      <input type="email" name="email" id="email" required autofocus autocomplete="username">
      <label for="password">Password</label>
      <input type="password" name="password" id="password" required autocomplete="current-password">
      <button type="submit" class="btn btn-primary btn-full">Login</button>
    </form>
  </div>
  <p class="auth-footer"><a href="register.php">Don't have an account? Register</a></p>
</div>
</body>
</html>
