<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/../helper/vnpay_secrets.php';
$vnpayCredentials = vnpay_get_credentials();
$vnp_TmnCode = $vnpayCredentials['tmn_code'];
$vnp_HashSecret = $vnpayCredentials['hash_secret'];
$vnp_Url = trim((string)(getenv('VNPAY_PAYMENT_URL') ?: 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html'));
$appBaseUrl = rtrim((string)(getenv('APP_BASE_URL') ?: 'http://127.0.0.1:8080/sell-shop-SPU'), '/');
$vnp_Returnurl = trim((string)(getenv('VNPAY_RETURN_URL') ?: $appBaseUrl . '/vnpay_php/vnpay_return.php'));
$vnp_IpnUrl = trim((string)(getenv('VNPAY_IPN_URL') ?: ''));
$vnp_apiUrl = 'http://sandbox.vnpayment.vn/merchant_webapi/merchant.html';
$apiUrl = 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction';
$startTime = date('YmdHis');
$expire = date('YmdHis', strtotime('+15 minutes', strtotime($startTime)));
