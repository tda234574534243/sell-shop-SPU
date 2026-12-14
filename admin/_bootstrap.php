<?php
if (session_status() === PHP_SESSION_NONE && !session_start()) {
    http_response_code(500);
    exit('Không thể khởi tạo phiên đăng nhập.');
}

if (empty($_SESSION['user_id'])) {
    header('Location: ../signIn.php');
    exit;
}

if ((int)($_SESSION['levelID'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}
