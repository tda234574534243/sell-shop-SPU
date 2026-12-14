<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ((int)($_SESSION['levelID'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

require_once __DIR__ . '/../helper/vnpay_secrets.php';

if (empty($_SESSION['vnpay_settings_csrf'])) {
    $_SESSION['vnpay_settings_csrf'] = bin2hex(random_bytes(32));
}

$hasSavedCredentials = vnpay_has_saved_credentials();
$hasEnvironmentCredentials = vnpay_has_environment_credentials();
?>
<?php include('../template/toastMess.php') ?>
<?php include "../template/sidebar.php"; ?>
<?php include('../template/head.php'); ?>

<div class="bg-light flex-fill">
    <div id="mainContent" class="p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">Cài đặt VNPay</h4>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Thông tin kết nối thanh toán</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="../controller/c_vnpay_settings.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['vnpay_settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label for="vnp_tmn_code" class="form-label">Terminal Code / Mã Website (vnp_TmnCode)</label>
                                <input
                                    type="password"
                                    id="vnp_tmn_code"
                                    name="vnp_TmnCode"
                                    class="form-control"
                                    value=""
                                    maxlength="256"
                                    autocomplete="off"
                                    spellcheck="false"
                                    placeholder="<?= $hasSavedCredentials ? 'Đã lưu; nhập mã mới để thay thế' : 'Nhập mã website do VNPay cấp' ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="vnp_hash_secret" class="form-label">Secret Key / Chuỗi bí mật tạo checksum (vnp_HashSecret)</label>
                                <input
                                    type="password"
                                    id="vnp_hash_secret"
                                    name="vnp_HashSecret"
                                    class="form-control"
                                    value=""
                                    maxlength="256"
                                    autocomplete="new-password"
                                    spellcheck="false"
                                    placeholder="<?= $hasSavedCredentials ? 'Đã lưu; nhập key mới để thay thế' : 'Nhập Secret Key do VNPay cấp' ?>"
                                >
                                <small class="text-muted">Không điền lại key hiện có để giữ nguyên. Giá trị đã lưu không được trả về trình duyệt.</small>
                            </div>

                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    id="clear_vnpay_credentials"
                                    name="clear_credentials"
                                    value="1"
                                    class="form-check-input"
                                >
                                <label for="clear_vnpay_credentials" class="form-check-label">Xóa credentials lưu trong admin</label>
                            </div>

                            <div class="alert <?= $hasSavedCredentials ? 'alert-success' : ($hasEnvironmentCredentials ? 'alert-info' : 'alert-warning') ?>">
                                <?php if ($hasSavedCredentials): ?>
                                    Credentials VNPay đã được lưu trong admin và không hiển thị lại.
                                <?php elseif ($hasEnvironmentCredentials): ?>
                                    Chưa lưu trong admin; PHP đang dùng credentials từ environment.
                                <?php else: ?>
                                    Chưa cấu hình đủ Terminal Code và Secret Key. Hãy nhập cả hai để bật thanh toán VNPay.
                                <?php endif; ?>
                                Key được lưu ngoài thư mục web và không lưu trong source code. Có thể đặt
                                <code>VNPAY_SECRET_FILE</code> thành đường dẫn tuyệt đối, bền vững ngoài web root.
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Lưu cấu hình VNPay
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
