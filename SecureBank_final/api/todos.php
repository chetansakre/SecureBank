<?php
require_once "../config/db.php";
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'api/todos.php');

$user_id = $_SESSION['user_id'];
$method  = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json');

// GET  – list all todos for the logged-in user
if ($method === 'GET') {
    $stmt = $conn->prepare(
        "SELECT id, title, is_done, created_at FROM todos WHERE user_id = ? ORDER BY created_at DESC"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode($rows);
    exit;
}

// POST – add / toggle / delete
if ($method === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? '');

    $action = $_POST['action'] ?? '';

    // --- ADD ---
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 255) {
            http_response_code(400);
            echo json_encode(['error' => 'Title must be 1–255 characters.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO todos (user_id, title) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $title);
        $stmt->execute();

        echo json_encode(['success' => true, 'id' => $stmt->insert_id, 'csrf_token' => $_SESSION['csrf_token']]);
        exit;
    }

    // --- TOGGLE ---
    if ($action === 'toggle') {
        $todo_id = intval($_POST['todo_id'] ?? 0);
        if ($todo_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid todo ID.']);
            exit;
        }

        $stmt = $conn->prepare(
            "UPDATE todos SET is_done = NOT is_done WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param("ii", $todo_id, $user_id);
        $stmt->execute();

        echo json_encode(['success' => $stmt->affected_rows === 1, 'csrf_token' => $_SESSION['csrf_token']]);
        exit;
    }

    // --- DELETE ---
    if ($action === 'delete') {
        $todo_id = intval($_POST['todo_id'] ?? 0);
        if ($todo_id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid todo ID.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM todos WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $todo_id, $user_id);
        $stmt->execute();

        echo json_encode(['success' => $stmt->affected_rows === 1, 'csrf_token' => $_SESSION['csrf_token']]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action.']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);
