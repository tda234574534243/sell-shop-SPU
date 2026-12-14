<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ((int)($_SESSION['levelID'] ?? 0) !== 1) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

require_once __DIR__ . '/../helper/chatbot_settings.php';

if (empty($_SESSION['chatbot_settings_csrf'])) {
    $_SESSION['chatbot_settings_csrf'] = bin2hex(random_bytes(32));
}

$config = chatbot_load_settings();
$hasSavedApiKey = chatbot_has_saved_api_key();
?>
<?php include('../template/toastMess.php') ?>
<?php include "../template/sidebar.php"; ?>
<?php include('../template/head.php'); ?>

<div class="bg-light flex-fill">
    <div id="mainContent" class="p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">Cài đặt chatbot</h4>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">API chatbot</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="../controller/c_chatbot_settings.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['chatbot_settings_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label for="chat_api_url" class="form-label">URL API chat</label>
                                <input
                                    type="url"
                                    id="chat_api_url"
                                    name="chat_api_url"
                                    class="form-control"
                                    value="<?= htmlspecialchars($config['chat_api_url'], ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="https://chat.example.com/api/chat"
                                    required
                                >
                                <small class="text-muted">Nhập URL đầy đủ của endpoint nhận tin nhắn. Production cần dùng HTTPS.</small>
                            </div>

                            <div class="mb-3">
                                <label for="history_api_url" class="form-label">URL API lịch sử chat</label>
                                <input
                                    type="url"
                                    id="history_api_url"
                                    name="history_api_url"
                                    class="form-control"
                                    value="<?= htmlspecialchars($config['history_api_url'], ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="https://chat.example.com/api/history"
                                    required
                                >
                                <small class="text-muted">Endpoint này được PHP gọi ở phía máy chủ để tải lịch sử chat.</small>
                            </div>

                            <div class="mb-3">
                                <label for="gemini_api_key" class="form-label">Gemini API key</label>
                                <input
                                    type="password"
                                    id="gemini_api_key"
                                    name="gemini_api_key"
                                    class="form-control"
                                    value=""
                                    maxlength="4096"
                                    autocomplete="off"
                                    spellcheck="false"
                                    placeholder="<?= $hasSavedApiKey ? 'Đã lưu key; nhập key mới để thay thế' : 'Nhập Gemini API key' ?>"
                                >
                                <small class="text-muted">Để trống để giữ nguyên key đã lưu. Key không được hiển thị lại hoặc gửi xuống trình duyệt sau khi lưu.</small>
                            </div>

                            <div class="form-check mb-3">
                                <input
                                    type="checkbox"
                                    id="clear_gemini_api_key"
                                    name="clear_gemini_api_key"
                                    value="1"
                                    class="form-check-input"
                                >
                                <label for="clear_gemini_api_key" class="form-check-label">Xóa key đã lưu trong admin</label>
                            </div>

                            <div class="alert <?= $hasSavedApiKey ? 'alert-success' : 'alert-info' ?>">
                                <?= $hasSavedApiKey
                                    ? 'Gemini API key đã được cấu hình trong admin.'
                                    : 'Chưa lưu key trong admin. Nếu Node.js có biến môi trường <code>GEMINI_API_KEY</code>, chatbot vẫn có thể dùng key đó.' ?>
                                Mặc định key được lưu ngoài thư mục web, không lưu cùng cấu hình URL. Với deploy, nên đặt
                                <code>CHATBOT_SECRET_FILE</code> thành đường dẫn tuyệt đối, bền vững và ngoài web root,
                                dùng chung cho PHP và Node.js.
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Lưu cấu hình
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
