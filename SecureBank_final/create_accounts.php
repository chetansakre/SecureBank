<?php
/**
 * Script to automatically create test accounts in SecureBank.
 * Usage: php create_accounts.php
 * Or via Docker: docker exec securebank_app php /var/www/html/create_accounts.php
 */

require_once "config/db.php";

$accounts = [
    ['username' => 'alice',   'email' => 'alice@securebank.test',   'password' => 'Alice@12345'],
    ['username' => 'bob',     'email' => 'bob@securebank.test',     'password' => 'Bob@12345'],
    ['username' => 'charlie', 'email' => 'charlie@securebank.test', 'password' => 'Charlie@12345'],
    ['username' => 'diana',   'email' => 'diana@securebank.test',   'password' => 'Diana@12345'],
    ['username' => 'eve',     'email' => 'eve@securebank.test',     'password' => 'Eve@12345'],
    ['username' => 'chetan',     'email' => 'chetan@gmail.com',     'password' => 'Chetan@123'],
    ['username' => 'jay',     'email' => 'jay@gmail.com',     'password' => 'Jay@12345'],
    ['username' => 'meet',     'email' => 'meet@gmail.com',     'password' => 'meet@12345'],
];

$stmt = $conn->prepare(
    "INSERT IGNORE INTO users (username, email, password_hash, balance) VALUES (?, ?, ?, 100.00)"
);

foreach ($accounts as $acc) {
    $hash = password_hash($acc['password'], PASSWORD_ARGON2ID);
    $stmt->bind_param("sss", $acc['username'], $acc['email'], $hash);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "Created: {$acc['username']} / {$acc['password']}\n";
    } else {
        echo "Skipped (already exists): {$acc['username']}\n";
    }
}

echo "\nDone. All accounts start with Rs. 100 balance.\n";
