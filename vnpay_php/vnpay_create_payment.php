<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vnpay_lib.php';
require_once __DIR__ . '/../model/m_hoadon.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$maHD = trim((string)($_POST['vnp_TxnRef'] ?? ''));
if ($maHD === '' || !ctype_digit($maHD) || empty($_SESSION['user_id'])) {
    http_response_code(400);
    exit('Thông tin đơn hàng không hợp lệ.');
}

if ($vnp_Returnurl === '') {
    http_response_code(503);
    exit('Cần cấu hình VNPAY_RETURN_URL bằng domain đã được VNPay phê duyệt; không dùng localhost.');
}

if ($vnp_TmnCode === '' || $vnp_HashSecret === '' || $vnp_Url === '') {
    http_response_code(503);
    exit('VNPay chưa được cấu hình đầy đủ.');
}

$hoadon = new M_hoadon();
$result = $hoadon->getHoaDon($maHD);
$order = $result ? $result->fetch_assoc() : null;
$hoadon->close();

if (!$order || (int)$order['MaTK'] !== (int)$_SESSION['user_id']) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng.');
}

if (($order['Status'] ?? '') !== 'Chờ thanh toán') {
    http_response_code(409);
    exit('Đơn hàng không còn ở trạng thái chờ thanh toán.');
}

$amountVnd = (float)$order['SoTien'];
$amountMinor = (int)round($amountVnd * 100);
if ($amountVnd <= 0 || $amountMinor <= 0 || strlen((string)$amountMinor) > 12) {
    http_response_code(400);
    exit('Số tiền thanh toán không hợp lệ.');
}

$locale = (($_POST['language'] ?? 'vn') === 'en') ? 'en' : 'vn';
$bankCode = trim((string)($_POST['bankCode'] ?? ''));
if ($bankCode !== '' && !preg_match('/^[A-Za-z0-9]{3,20}$/', $bankCode)) {
    http_response_code(400);
    exit('Phương thức thanh toán không hợp lệ.');
}

$createdAt = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$inputData = [
    'vnp_Version' => '2.1.0',
    'vnp_TmnCode' => $vnp_TmnCode,
    'vnp_Amount' => (string)$amountMinor,
    'vnp_Command' => 'pay',
    'vnp_CreateDate' => $createdAt->format('YmdHis'),
    'vnp_CurrCode' => 'VND',
    'vnp_IpAddr' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
    'vnp_Locale' => $locale,
    'vnp_OrderInfo' => 'Thanh toan don hang ' . $maHD,
    'vnp_OrderType' => 'other',
    'vnp_ReturnUrl' => $vnp_Returnurl,
    'vnp_TxnRef' => $maHD,
    'vnp_ExpireDate' => $createdAt->modify('+15 minutes')->format('YmdHis')
];

if ($bankCode !== '') {
    $inputData['vnp_BankCode'] = $bankCode;
}

$paymentUrl = VnpayLibrary::buildPaymentUrl($inputData, $vnp_Url, $vnp_HashSecret);
header('Cache-Control: no-store');
header('Location: ' . $paymentUrl, true, 302);
exit;
