<?php

require_once __DIR__ . '/../model/m_database.php';

function chatbot_history_connection()
{
    $database = new M_database();
    $connection = $database->getConnection();

    if (!($connection instanceof mysqli) || $connection->connect_errno) {
        throw new RuntimeException('Không thể kết nối cơ sở dữ liệu lịch sử chatbot.');
    }

    if (!$connection->set_charset('utf8mb4')) {
        throw new RuntimeException('Không thể cấu hình mã hóa cơ sở dữ liệu lịch sử chatbot.');
    }

    $sql = "CREATE TABLE IF NOT EXISTS chatbot_history (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(64) NOT NULL,
        user_id INT(6) UNSIGNED NOT NULL,
        role ENUM('user', 'bot') NOT NULL,
        message MEDIUMTEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_chatbot_history_user_id_id (user_id, id),
        INDEX idx_chatbot_history_session_id (user_id, session_id, id),
        CONSTRAINT fk_chatbot_history_user
            FOREIGN KEY (user_id) REFERENCES Account (MaTK) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$connection->query($sql)) {
        throw new RuntimeException('Không thể khởi tạo bảng lịch sử chatbot.');
    }

    return $connection;
}
