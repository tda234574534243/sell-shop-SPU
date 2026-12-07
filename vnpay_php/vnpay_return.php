<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vnpay_lib.php';
require_once __DIR__ . '/../model/m_hoadon.php';

$params = [];
foreach ($_GET as $key => $value) {
    if (strpos($key, 'vnp_') === 0 && is_scalar($value)) {
        $params[$key] = (string)$value;
    }
}

$message = 'Không thể xác minh kết quả thanh toán.';
$resultClass = 'text-danger';
$verified = VnpayLibrary::verifySignature($params, $vnp_HashSecret)
    && ($params['vnp_TmnCode'] ?? '') === $vnp_TmnCode;

if ($verified
    && isset($params['vnp_TxnRef'], $params['vnp_Amount'], $params['vnp_ResponseCode'], $params['vnp_TransactionStatus'])
    && ctype_digit($params['vnp_Amount'])) {
    $model = new M_hoadon();
    $result = $model->applyVnpayResult(
        $params['vnp_TxnRef'],
        $params['vnp_Amount'],
        $params['vnp_ResponseCode'],
        $params['vnp_TransactionStatus']
    );
    $model->close();

    if ($result['result'] === 'confirmed' && !empty($result['paid'])) {
        $message = 'Thanh toán thành công. Đơn hàng đã được xác nhận.';
        $resultClass = 'text-success';
    } elseif ($result['result'] === 'already_confirmed' && !empty($result['paid'])) {
        $message = 'Thanh toán thành công. Đơn hàng đã được xác nhận.';
        $resultClass = 'text-success';
    } elseif ($result['result'] === 'confirmed' || $result['result'] === 'already_confirmed') {
        $message = 'Giao dịch chưa thanh toán thành công. Bạn có thể tạo đơn hàng mới để thử lại.';
    } elseif ($result['result'] === 'not_found') {
        $message = 'Không tìm thấy đơn hàng tương ứng.';
    } elseif ($result['result'] === 'invalid_amount') {
        $message = 'Số tiền thanh toán không khớp với đơn hàng.';
    } elseif ($result['result'] === 'server_error') {
        http_response_code(500);
        $message = 'Hệ thống chưa cập nhật được đơn hàng. Vui lòng liên hệ hỗ trợ.';
    }
}

$escape = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kết quả thanh toán</title>
    <link href="./assets/bootstrap.min.css" rel="stylesheet">
    <link href="./assets/jumbotron-narrow.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; }
        .container { max-width: 720px; margin-top: 40px; }
        .result-card { padding: 28px; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; }
        .result-card h2 { margin-top: 0; }
        .result-message { font-size: 1.1rem; font-weight: 600; }
    </style>
</head>
<body>
    <main class="container">
        <section class="result-card">
            <h2>Kết quả thanh toán</h2>
            <p class="result-message <?= $resultClass ?>"><?= $escape($message) ?></p>
            <?php if ($verified): ?>
                <dl class="row">
                    <dt class="col-sm-4">Mã đơn hàng</dt>
                    <dd class="col-sm-8"><?= $escape($params['vnp_TxnRef'] ?? '') ?></dd>
                    <dt class="col-sm-4">Số tiền</dt>
                    <dd class="col-sm-8">
                        <?= isset($params['vnp_Amount']) && ctype_digit($params['vnp_Amount'])
                            ? number_format(((int)$params['vnp_Amount']) / 100, 0, ',', '.') . ' VND'
                            : '—' ?>
                    </dd>
                    <dt class="col-sm-4">Mã phản hồi</dt>
                    <dd class="col-sm-8"><?= $escape($params['vnp_ResponseCode'] ?? '') ?></dd>
                </dl>
            <?php endif; ?>
            <a class="btn btn-primary" href="../index.php">Về trang chủ</a>
            <a class="btn btn-outline-secondary" href="../user.php">Xem đơn hàng</a>
        </section>
    </main>
</body>
</html>
