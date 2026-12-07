<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vnpay_lib.php';
require_once __DIR__ . '/../model/m_hoadon.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
}

$params = [];
foreach ($_GET as $key => $value) {
    if (strpos($key, 'vnp_') === 0 && is_scalar($value)) {
        $params[$key] = (string)$value;
    }
}

$reply = static function ($code, $message) {
    echo json_encode(['RspCode' => $code, 'Message' => $message], JSON_UNESCAPED_UNICODE);
};

if (empty($params)) {
    $reply('99', 'Invalid request');
    exit;
}

if (!VnpayLibrary::verifySignature($params, $vnp_HashSecret)) {
    $reply('97', 'Invalid signature');
    exit;
}

if (($params['vnp_TmnCode'] ?? '') !== $vnp_TmnCode) {
    $reply('97', 'Invalid merchant');
    exit;
}

$required = ['vnp_TxnRef', 'vnp_Amount', 'vnp_ResponseCode', 'vnp_TransactionStatus'];
foreach ($required as $key) {
    if (!isset($params[$key]) || $params[$key] === '') {
        $reply('99', 'Missing required data');
        exit;
    }
}

if (!ctype_digit($params['vnp_Amount'])) {
    $reply('04', 'Invalid amount');
    exit;
}

$model = new M_hoadon();
$result = $model->applyVnpayResult(
    $params['vnp_TxnRef'],
    $params['vnp_Amount'],
    $params['vnp_ResponseCode'],
    $params['vnp_TransactionStatus']
);
$model->close();

switch ($result['result']) {
    case 'confirmed':
        $reply('00', 'Confirm Success');
        break;
    case 'already_confirmed':
        $reply('02', 'Order already confirmed');
        break;
    case 'not_found':
        $reply('01', 'Order not found');
        break;
    case 'invalid_amount':
        $reply('04', 'Invalid amount');
        break;
    default:
        $reply('99', 'Unable to update order');
        break;
}
