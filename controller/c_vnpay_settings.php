<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ((int)($_SESSION['levelID'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền thực hiện thao tác này.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/vnpay_settings.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($csrfToken)
    || empty($_SESSION['vnpay_settings_csrf'])
    || !hash_equals($_SESSION['vnpay_settings_csrf'], $csrfToken)
) {
    http_response_code(403);
    exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
}

require_once __DIR__ . '/../helper/vnpay_secrets.php';

try {
    $tmnCode = vnpay_validate_credential($_POST['vnp_TmnCode'] ?? '', 'Terminal Code');
    $hashSecret = vnpay_validate_credential($_POST['vnp_HashSecret'] ?? '', 'Secret Key');
    $clearCredentials = ($_POST['clear_credentials'] ?? '') === '1';

    if ($clearCredentials && $tmnCode === '' && $hashSecret === '') {
        vnpay_clear_saved_credentials();
        $message = 'Đã xóa credentials lưu trong admin. Environment vẫn được dùng nếu đã cấu hình.';
    } elseif ($tmnCode === '' && $hashSecret === '') {
        $message = 'Credentials VNPay được giữ nguyên.';
    } elseif ($tmnCode === '' || $hashSecret === '') {
        throw new InvalidArgumentException('Cần nhập cả Terminal Code và Secret Key.');
    } else {
        vnpay_save_credentials($tmnCode, $hashSecret);
        $message = 'Đã cập nhật cấu hình VNPay.';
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
    error_log('VNPay settings save failed: ' . $e->getMessage());
    $_SESSION['toast'] = [
        'title' => 'Lỗi',
        'message' => 'Không thể lưu cấu hình VNPay. Kiểm tra quyền ghi tệp bí mật.',
        'type' => 'error',
        'duration' => 4000
    ];
}

header('Location: ../admin/vnpay_settings.php');
exit;
