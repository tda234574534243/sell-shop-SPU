<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../model/m_voucher.php';

$voucher = $_GET['voucher'] ?? '';
$voucher = trim($voucher);

$response = ['valid' => false, 'message' => 'Mã giảm giá không tồn tại'];

if ($voucher !== '') {
    $model = new M_voucher();
    $validation = $model->validateCode($voucher);
    $model->close();

    if ($validation['valid']) {
        $row = $validation['voucher'];
        $response['valid'] = true;
        $response['message'] = $validation['message'];
        $response['discountPercent'] = $row['DiscountPercent'] ?? null;
        $response['discountAmount'] = $row['DiscountAmount'] ?? null;
        $response['discount'] = $row['DiscountPercent'] ?? 0;
    } else {
        $response['message'] = $validation['message'];
    }
}

echo json_encode($response);