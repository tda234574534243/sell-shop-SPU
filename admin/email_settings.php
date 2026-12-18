<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../helper/email_settings.php';
require_once __DIR__ . '/../helper/email_verification.php';

if (empty($_SESSION['email_settings_csrf'])) {
    $_SESSION['email_settings_csrf'] = bin2hex(random_bytes(32));
}

$hasSavedAppPassword = email_has_saved_app_password();
$hasEnvironmentCredentials = email_has_environment_credentials();
$gmailAddress = email_get_current_gmail_address();
$emailVerificationRequired = email_verification_is_required();
?>
<?php include('../template/toastMess.php') ?>
<?php include "../template/sidebar.php"; ?>
<?php include('../template/head.php'); ?>

<div class="bg-light flex-fill">
    <div id="mainContent" class="p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">Cài đặt Gmail</h4>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Gửi email qua Gmail SMTP</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="../controller/c_email_settings.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['email_settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label for="gmail_address" class="form-label">Địa chỉ Gmail</label>
                                <input
                                    type="email"
                                    id="gmail_address"
                                    name="gmail_address"
                                    class="form-control"
                                    value="<?= htmlspecialchars($gmailAddress, ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="254"
                                    autocomplete="username"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label for="gmail_app_password" class="form-label">Google App Password</label>
                                <input
                                    type="password"
                                    id="gmail_app_password"
                                    name="gmail_app_password"
                                    class="form-control"
                                    value=""
                                    maxlength="20"
                                    autocomplete="new-password"
                                    spellcheck="false"
                                    placeholder="<?= $hasSavedAppPassword ? 'Đã lưu; để trống để giữ nguyên' : 'Nhập App Password 16 ký tự' ?>"
                                >
                                <small class="text-muted">
                                    Cần bật Xác minh 2 bước cho Google Account rồi tạo App Password. Có thể dán mật khẩu có dấu cách.
                                    Không nhập mật khẩu đăng nhập Gmail thông thường.
                                </small>
                            </div>

                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    id="clear_gmail_app_password"
                                    name="clear_app_password"
                                    value="1"
                                    class="form-check-input"
                                >
                                <label for="clear_gmail_app_password" class="form-check-label">Xóa App Password đã lưu trong admin</label>
                            </div>

                            <div class="alert <?= $hasSavedAppPassword ? 'alert-success' : ($hasEnvironmentCredentials ? 'alert-info' : 'alert-warning') ?>">
                                <?php if ($hasSavedAppPassword): ?>
                                    App Password đã được lưu ngoài thư mục web và không hiển thị lại.
                                <?php elseif ($hasEnvironmentCredentials): ?>
                                    Chưa lưu trong admin; hệ thống đang dùng EMAIL_SMTP_USERNAME và EMAIL_SMTP_PASSWORD từ environment.
                                <?php else: ?>
                                    Chưa cấu hình App Password. Email xác thực và mã OTP sẽ không gửi được.
                                <?php endif; ?>
                                Có thể đặt <code>EMAIL_SECRET_FILE</code> thành đường dẫn tuyệt đối, bền vững và ngoài web root khi deploy.
                            </div>
                            <div class="alert alert-info mb-0">
                                Xác minh email khi đăng ký:
                                <strong><?= $emailVerificationRequired ? 'Bắt buộc với tài khoản thường' : 'Không bắt buộc' ?></strong>.
                                Có thể đổi bằng <code>EMAIL_VERIFICATION_REQUIRED=true|false</code> trong môi trường rồi khởi động lại ứng dụng.
                                Tài khoản admin không bị chặn bởi cờ này.
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Lưu cấu hình Gmail
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../template/script_footer.php'); ?>
