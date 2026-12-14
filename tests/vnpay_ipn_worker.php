<?php
$encodedParams = $argv[1] ?? '';
$json = base64_decode($encodedParams, true);
$params = is_string($json) ? json_decode($json, true) : null;

if (!is_array($params)) {
    fwrite(STDERR, "Invalid VNPay test payload.\n");
    exit(2);
}

$_GET = $params;
require __DIR__ . '/../vnpay_php/vnpay_ipn.php';
