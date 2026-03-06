<?php
// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verify_csrf($token) {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        http_response_code(403);
        die("CSRF validation failed.");
    }
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("CSRF validation failed.");
    }
    // Rotate token after each use
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
