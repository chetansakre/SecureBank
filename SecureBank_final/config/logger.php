<?php
function log_activity($conn, $username, $page) {
    $ip = $_SERVER['REMOTE_ADDR'];

    $stmt = $conn->prepare(
        "INSERT INTO activity_logs (username, page_visited, ip_address)
         VALUES (?, ?, ?)"
    );
    $stmt->bind_param("sss", $username, $page, $ip);
    $stmt->execute();
}
?>