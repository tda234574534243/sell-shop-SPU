<?php
require('../model/m_account.php');
if (file_exists(__DIR__ . '/../helper/logger.php')) require_once __DIR__ . '/../helper/logger.php';
require_once __DIR__ . '/../helper/email_verification.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$tenTK = trim($_POST['TenTK'] ?? '');
$email = trim($_POST['Email'] ?? '');
$sdt = trim($_POST['SDT'] ?? '');
$diaChi = trim($_POST['DiaChi'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirmPassword = trim($_POST['confirnPassword'] ?? '');
$verificationRequired = email_verification_is_required();



// Kiểm tra mật khẩu khớp nhau
if ($password !== $confirmPassword) {
    header("Location: ../signUp.php?error=passwordmismatch");
    exit();
}

if ($verificationRequired) {
    email_get_app_base_url();
}

$acc = new M_account();
$conn = $acc->getConnection();

try {
    $colCheck = $conn->query("SHOW COLUMNS FROM Account LIKE 'Verified'");
    if ($colCheck === false) {
        throw new RuntimeException($conn->error);
    }

    if ($colCheck->num_rows === 0 && !$conn->query("ALTER TABLE Account ADD COLUMN Verified tinyint(1) NOT NULL DEFAULT 0")) {
        throw new RuntimeException($conn->error);
    }
} catch (RuntimeException $e) {
    error_log('Signup verification schema setup failed: ' . $e->getMessage());
    header("Location: ../signUp.php?error=setup");
    exit();
}

// Kiểm tra tài khoản đã tồn tại
if ($acc->isUserExist($email, $sdt)) {
    header("Location: ../signUp.php?error=exists");
    exit();
}

// Thêm tài khoản
if ($acc->insertAccount($tenTK, $email, $sdt, $diaChi, $password, !$verificationRequired)) {
    if (!$verificationRequired) {
        $_SESSION['toast'] = [
            'title' => 'Tài khoản đã được tạo',
            'message' => 'Đăng ký thành công. Bạn có thể đăng nhập ngay.',
            'type' => 'success',
            'duration' => 5000
        ];
        if (function_exists('log_action')) {
            log_action('INFO', 'New user registered', ['username' => $tenTK, 'email' => $email, 'email_verification_required' => false]);
        }
        header('Location: ../signUp.php?message=' . urlencode('Đăng ký thành công. Bạn có thể đăng nhập ngay.') . '&status=success');
        exit();
    }

    // create verification token and store in redis
    require_once __DIR__ . '/../redis/redis_helper.php';
    require_once __DIR__ . '/../redis/email_helper.php';

    $token = bin2hex(random_bytes(16));
    $rh = new RedisHelper();
    // store email under verify:token for 24 hours
    $rh->set('verify:' . $token, $email, 60*60*24);

    $verifyUrl = email_build_verification_url($token);

    $subject = 'Xác thực email của bạn';
    $body = "<p>Xin chào " . htmlspecialchars($tenTK, ENT_QUOTES, 'UTF-8') . ",</p>" .
            "<p>Cảm ơn bạn đã đăng ký. Vui lòng bấm vào liên kết bên dưới để xác thực email:</p>" .
            "<p><a href=\"{$verifyUrl}\">Xác thực email</a></p>" .
            "<p>Liên kết sẽ hết hạn sau 24 giờ.</p>";
    try {
        $emailSent = (new EmailHelper())->send($email, $subject, $body);
    } catch (RuntimeException $e) {
        error_log('Signup verification email could not be sent: ' . $e->getMessage());
        $emailSent = false;
    }

    if (!$emailSent) {
        $_SESSION['toast'] = [
            'title' => 'Tài khoản đã được tạo',
            'message' => 'Chưa gửi được email xác thực. Vui lòng kiểm tra cấu hình Gmail hoặc thử gửi lại email xác thực.',
            'type' => 'error',
            'duration' => 7000
        ];
        header('Location: ../signIn.php?unverified=1&email=' . urlencode($email));
        exit();
    }

     $_SESSION['toast'] = [
            'title' => 'Thông báo',
            'message' => 'Đăng kí tài khoản thành công! Vui lòng kiểm tra email để xác thực.',
            'type' => 'success',
            'duration' => 5000
    ];
    if (function_exists('log_action')) {
        log_action('INFO', 'New user registered (pending verification)', ['username' => $tenTK, 'email' => $email]);
    }
    header("Location: ../signUp.php?message=Đăng ký thành công. Vui lòng kiểm tra email để xác thực.&status=success");
    exit();
} else {
    header("Location: ../signUp.php?error=insertfail");
    exit();
}