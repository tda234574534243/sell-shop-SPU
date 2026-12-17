<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}

$sessionId = $_GET['session_id'] ?? null;
if (
    $sessionId !== null
    && (!is_string($sessionId) || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $sessionId))
) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_session_id']);
    exit;
}

require_once __DIR__ . '/../helper/chatbot_history.php';

$connection = null;
$statement = null;
try {
    $connection = chatbot_history_connection();
    if ($sessionId !== null) {
        $statement = $connection->prepare(
            'SELECT session_id, role, message, created_at
             FROM chatbot_history
             WHERE user_id = ? AND session_id = ?
             ORDER BY id ASC
             LIMIT 2000'
        );
        if (!$statement) {
            throw new RuntimeException('Không thể truy vấn tin nhắn chatbot.');
        }

        $statement->bind_param('is', $userId, $sessionId);
        $statement->execute();
        $result = $statement->get_result();
        if (!$result) {
            throw new RuntimeException('Không thể đọc tin nhắn chatbot.');
        }
        $response = ['messages' => $result->fetch_all(MYSQLI_ASSOC)];
    } else {
        $statement = $connection->prepare(
            'SELECT
                history.session_id,
                MAX(history.created_at) AS updated_at,
                COUNT(*) AS message_count,
                (
                    SELECT LEFT(first_message.message, 160)
                    FROM chatbot_history AS first_message
                    WHERE first_message.user_id = history.user_id
                      AND first_message.session_id = history.session_id
                      AND first_message.role = \'user\'
                    ORDER BY first_message.id ASC
                    LIMIT 1
                ) AS title
             FROM chatbot_history AS history
             WHERE history.user_id = ?
             GROUP BY history.user_id, history.session_id
             ORDER BY MAX(history.id) DESC
             LIMIT 100'
        );
        if (!$statement) {
            throw new RuntimeException('Không thể truy vấn các phiên chat.');
        }

        $statement->bind_param('i', $userId);
        $statement->execute();
        $result = $statement->get_result();
        if (!$result) {
            throw new RuntimeException('Không thể đọc các phiên chat.');
        }
        $response = ['sessions' => $result->fetch_all(MYSQLI_ASSOC)];
    }

    echo json_encode(
        $response,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (Throwable $error) {
    error_log('Chat history load failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'history_load_failed']);
} finally {
    if ($statement instanceof mysqli_stmt) {
        $statement->close();
    }
    if ($connection instanceof mysqli) {
        $connection->close();
    }
}
