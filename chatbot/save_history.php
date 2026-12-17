<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (
    !is_string($csrfToken)
    || empty($_SESSION['chatbot_history_csrf'])
    || !hash_equals($_SESSION['chatbot_history_csrf'], $csrfToken)
) {
    http_response_code(403);
    echo json_encode(['error' => 'invalid_csrf_token']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$sessionId = is_array($payload) ? ($payload['session_id'] ?? '') : '';
$messages = is_array($payload) ? ($payload['messages'] ?? null) : null;

if (
    !is_string($sessionId)
    || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $sessionId)
    || !is_array($messages)
    || count($messages) !== 2
    || !isset($messages[0], $messages[1])
    || !is_array($messages[0])
    || !is_array($messages[1])
    || ($messages[0]['role'] ?? null) !== 'user'
    || ($messages[1]['role'] ?? null) !== 'bot'
) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_history_payload']);
    exit;
}

foreach ($messages as $entry) {
    if (
        !isset($entry['message'])
        || !is_string($entry['message'])
        || trim($entry['message']) === ''
        || strlen($entry['message']) > 20000
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'invalid_history_message']);
        exit;
    }
}

require_once __DIR__ . '/../helper/chatbot_history.php';

$connection = null;
$statement = null;
try {
    $connection = chatbot_history_connection();
    $statement = $connection->prepare(
        'INSERT INTO chatbot_history (session_id, user_id, role, message)
         VALUES (?, ?, ?, ?)'
    );
    if (!$statement) {
        throw new RuntimeException('Không thể chuẩn bị lưu lịch sử chatbot.');
    }

    $connection->begin_transaction();
    foreach ($messages as $entry) {
        $role = $entry['role'];
        $message = $entry['message'];
        $statement->bind_param('siss', $sessionId, $userId, $role, $message);
        $statement->execute();
    }
    $connection->commit();

    http_response_code(201);
    echo json_encode(['saved' => true]);
} catch (Throwable $error) {
    if ($connection instanceof mysqli) {
        try {
            $connection->rollback();
        } catch (Throwable $rollbackError) {
            error_log('Chat history rollback failed: ' . $rollbackError->getMessage());
        }
    }
    error_log('Chat history save failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'history_save_failed']);
} finally {
    if ($statement instanceof mysqli_stmt) {
        $statement->close();
    }
    if ($connection instanceof mysqli) {
        $connection->close();
    }
}
