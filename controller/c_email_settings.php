<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ((int)($_SESSION['levelID'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền thực hiện thao tác này.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/email_settings.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken)
    || empty($_SESSION['email_settings_csrf'])
    || !hash_equals($_SESSION['email_settings_csrf'], $csrfToken)
) {
    http_response_code(403);
    exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
}

require_once __DIR__ . '/../helper/email_settings.php';

try {
    $gmailAddress = email_validate_gmail_address($_POST['gmail_address'] ?? '');
    $appPassword = $_POST['gmail_app_password'] ?? '';
    if (!is_string($appPassword)) {
        throw new InvalidArgumentException('Google App Password không hợp lệ.');
    }

    $clearAppPassword = ($_POST['clear_app_password'] ?? '') === '1';
    if ($clearAppPassword && trim($appPassword) !== '') {
        throw new InvalidArgumentException('Bỏ chọn xóa mật khẩu hoặc xóa mật khẩu mới nhập.');
    }

    if ($clearAppPassword) {
        email_clear_saved_credentials();
        $message = 'Đã xóa cấu hình Gmail lưu trong admin. Environment vẫn được dùng nếu đã cấu hình.';
    } elseif (trim($appPassword) !== '') {
        email_save_credentials($gmailAddress, $appPassword);
        $message = 'Đã cập nhật cấu hình Gmail.';
    } else {
        $savedCredentials = email_read_saved_credentials();
        if ($savedCredentials !== null) {
            if (!hash_equals($savedCredentials['gmail_address'], $gmailAddress)) {
                throw new InvalidArgumentException('Nhập App Password mới khi thay đổi địa chỉ Gmail.');
            }
            $message = 'Cấu hình Gmail được giữ nguyên.';
        } elseif (
            email_has_environment_credentials()
            && hash_equals(email_get_current_gmail_address(), $gmailAddress)
        ) {
            $message = 'Cấu hình Gmail từ environment được giữ nguyên.';
        } else {
            throw new InvalidArgumentException('Hãy nhập Google App Password để cấu hình Gmail.');
        }
    }

    $_SESSION['toast'] = [
        'title' => 'Thành công',
        'message' => $message,
        'type' => 'success',
        'duration' => 3500
    ];
} catch (InvalidArgumentException $e) {
    $_SESSION['toast'] = [
        'title' => 'Lỗi',
        'message' => $e->getMessage(),
        'type' => 'error',
        'duration' => 4000
    ];
} catch (RuntimeException $e) {
    error_log('Email settings save failed: ' . $e->getMessage());
    $_SESSION['toast'] = [
        'title' => 'Lỗi',
        'message' => 'Không thể lưu cấu hình Gmail. Kiểm tra quyền ghi tệp bí mật.',
        'type' => 'error',
        'duration' => 4000
    ];
}

header('Location: ../admin/email_settings.php');
exit;
