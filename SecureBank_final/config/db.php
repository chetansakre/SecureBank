<?php
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: 'chetan123';   // no hardcoded password
$db   = getenv('DB_NAME') ?: 'securebank';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    // Never expose details - log internally only
    error_log("DB connection failed: " . $conn->connect_error);
    http_response_code(500);
    die("Service unavailable. Please try again later.");
}

$conn->set_charset("utf8mb4");
