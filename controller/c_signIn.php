<?php
require('../model/m_account.php');
if (file_exists(__DIR__ . '/../helper/logger.php')) require_once __DIR__ . '/../helper/logger.php';
require_once __DIR__ . '/../helper/email_verification.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Lấy dữ liệu từ form
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$verificationRequired = email_verification_is_required();

// Kiểm tra đầu vào
if (empty($email) || empty($password)) {
    header('Location: ../signIn.php?error=missing');
    exit;
}

// Kiểm tra định dạng email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../signIn.php?error=email');
    exit;
}

$acc = new M_account();
$result = $acc->findAccountByEmail($email);

if ($result && $result->num_rows > 0) {
    $account = $result->fetch_assoc();

    // Nếu cột Locked tồn tại và bằng 1 thì chặn đăng nhập
    if (isset($account['Locked']) && intval($account['Locked']) === 1) {
        header('Location: ../signIn.php?error=locked');
        exit();
    }

    if (password_verify($password, $account['Password'])) {
        if (email_account_requires_verification($account, $verificationRequired)) {
            $_SESSION['toast'] = [
                'title' => 'Xác thực email',
                'message' => 'Tài khoản cần xác thực email trước khi đăng nhập.',
                'type' => 'error',
                'duration' => 6000
            ];
            header('Location: ../signIn.php?unverified=1&email=' . urlencode($email));
            exit();
        }

        // Lưu thông tin vào session
        $_SESSION['user_id'] = $account["MaTK"];
        $_SESSION['username'] =  $account['TenTK'];
        $_SESSION['levelID'] = $account['LevelID'];
        // show welcome banner on next page load (homepage)
        $_SESSION['show_welcome_banner'] = true;

        // Always redirect to the public site home. Admins can access the admin panel from the site.
        $_SESSION['toast'] = [
            'title' => 'Thông báo',
            'message' => 'Đăng nhập thành công!',
            'type' => 'success',
            'duration' => 3000
        ];
        if (function_exists('log_action')) {
            log_action('INFO', 'User logged in', ['user_id' => $account['MaTK'], 'username' => $account['TenTK']]);
        }
        header('Location: ../index.php');
        exit();
    }
}

header('Location: ../signIn.php?error=invalid');
exit();

?>