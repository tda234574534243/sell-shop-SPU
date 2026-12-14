<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ((int)($_SESSION['levelID'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền thực hiện thao tác này.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/chatbot_settings.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken)
    || empty($_SESSION['chatbot_settings_csrf'])
    || !hash_equals($_SESSION['chatbot_settings_csrf'], $csrfToken)
) {
    http_response_code(403);
    exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
}

require_once __DIR__ . '/../helper/chatbot_settings.php';

try {
    if (!is_string($_POST['chat_api_url'] ?? null) || !is_string($_POST['history_api_url'] ?? null)) {
        throw new InvalidArgumentException('Các URL API phải là chuỗi hợp lệ.');
    }

    $postedApiKey = $_POST['gemini_api_key'] ?? '';
    $apiKey = chatbot_validate_api_key($postedApiKey);
    $clearApiKey = ($_POST['clear_gemini_api_key'] ?? '') === '1';

    chatbot_save_settings(
        $_POST['chat_api_url'],
        $_POST['history_api_url']
    );

    if ($clearApiKey && $apiKey === '') {
        chatbot_clear_saved_api_key();
        $keyMessage = ' Key đã lưu trong admin được xóa; chatbot có thể dùng GEMINI_API_KEY nếu đã cấu hình.';
    } elseif ($apiKey !== '') {
        chatbot_save_api_key($apiKey);
        $keyMessage = ' Gemini API key đã được cập nhật.';
    } else {
        $keyMessage = '';
    }

    $_SESSION['toast'] = [
        'title' => 'Thành công',
        'message' => 'Cấu hình chatbot đã được lưu.' . $keyMessage,
        'type' => 'success',
        'duration' => 2500
    ];
} catch (InvalidArgumentException $e) {
    $_SESSION['toast'] = [
        'title' => 'Lỗi',
        'message' => $e->getMessage(),
        'type' => 'danger',
        'duration' => 4000
    ];
} catch (RuntimeException $e) {
    error_log('Chatbot settings save failed: ' . $e->getMessage());
    $_SESSION['toast'] = [
        'title' => 'Lỗi',
        'message' => 'Không thể lưu cấu hình chatbot. Kiểm tra quyền ghi thư mục dự án và tệp bí mật.',
        'type' => 'danger',
        'duration' => 4000
    ];
}

header('Location: ../admin/chatbot_settings.php');
exit;
