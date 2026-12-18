<?php
// Resend verification link for an email address
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/redis_helper.php';
require_once __DIR__ . '/email_helper.php';
require_once __DIR__ . '/../model/m_account.php';
require_once __DIR__ . '/../helper/email_verification.php';

function redirectFromResendVerification($message, $type, $email = null)
{
    $_SESSION['toast'] = [
        'title' => $type === 'success' ? 'Thông báo' : 'Không gửi được email',
        'message' => $message,
        'type' => $type,
        'duration' => 6000
    ];

    $target = '../signIn.php';
    if (is_string($email) && $email !== '') {
        $target .= '?unverified=1&email=' . urlencode($email);
    }

    header('Location: ' . $target);
    exit;
}

if (!email_verification_is_required()) {
    redirectFromResendVerification('Xác thực email hiện đang tắt; bạn có thể đăng nhập bình thường.', 'success');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $email = trim($_GET['email'] ?? '');
} else {
    $email = trim($_POST['email'] ?? '');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectFromResendVerification('Email không hợp lệ.', 'error');
}

email_get_app_base_url();

$acc = new M_account();
$res = $acc->findAccountByEmail($email);
if (!$res || $res->num_rows == 0) {
    redirectFromResendVerification('Không tìm thấy tài khoản với email này.', 'error');
}
$account = $res->fetch_assoc();
if (array_key_exists('Verified', $account) && (int)$account['Verified'] === 1) {
    redirectFromResendVerification('Email này đã được xác thực.', 'success', $email);
}

$token = bin2hex(random_bytes(16));
$rh = new RedisHelper();
$rh->set('verify:' . $token, $email, 60*60*24);

// build verify url
$verifyUrl = email_build_verification_url($token);

$subject = 'Xác thực email của bạn';
$body = "<p>Xin chào,</p><p>Vui lòng bấm vào liên kết sau để xác thực email của bạn:</p><p><a href=\"{$verifyUrl}\">Xác thực email</a></p><p>Liên kết có hiệu lực 24 giờ.</p>";
try {
    $emailSent = (new EmailHelper())->send($email, $subject, $body);
} catch (RuntimeException $e) {
    error_log('Verification email resend failed: ' . $e->getMessage());
    $emailSent = false;
}

if (!$emailSent) {
    redirectFromResendVerification(
        'Chưa gửi được email. Quản trị viên cần kiểm tra Gmail App Password trong phần cài đặt.',
        'error',
        $email
    );
}

redirectFromResendVerification('Đã gửi lại email xác thực. Vui lòng kiểm tra hộp thư.', 'success', $email);
?>
