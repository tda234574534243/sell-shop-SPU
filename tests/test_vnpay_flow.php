<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
chdir(__DIR__ . '/..');

putenv('VNPAY_TMN_CODE=TESTCODE');
putenv('VNPAY_HASH_SECRET=local-test-secret');
putenv('VNPAY_RETURN_URL');
$previousAppBaseUrl = getenv('APP_BASE_URL');
putenv('APP_BASE_URL');
$testSecretFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vnpay-flow-secret-' . bin2hex(random_bytes(8)) . '.json';
$previousSecretFile = getenv('VNPAY_SECRET_FILE');
putenv('VNPAY_SECRET_FILE=' . $testSecretFile);

require_once 'vnpay_php/vnpay_lib.php';
require_once 'vnpay_php/config.php';
require_once 'model/m_hoadon.php';
require_once 'model/m_lsMua.php';

$failures = 0;

function assertVnpay($label, $condition, &$failures) {
    if ($condition) {
        echo "[PASS] $label\n";
    } else {
        echo "[FAIL] $label\n";
        $failures++;
    }
}

function runVnpayIpn($params)
{
    $payload = base64_encode(json_encode($params));
    $process = proc_open(
        [PHP_BINARY, __DIR__ . '/vnpay_ipn_worker.php', $payload],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ],
        $pipes,
        dirname(__DIR__)
    );

    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start the VNPay IPN test worker.');
    }

    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errorOutput = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        throw new RuntimeException('VNPay IPN test worker failed: ' . $errorOutput);
    }

    $reply = json_decode($output, true);
    if (!is_array($reply)) {
        throw new RuntimeException('VNPay IPN test worker returned invalid JSON.');
    }

    return $reply;
}

$secret = 'local-test-secret';
$invoice = new M_hoadon();
$sample = [
    'vnp_TmnCode' => 'TESTCODE',
    'vnp_Amount' => '1234500',
    'vnp_OrderInfo' => 'Thanh toan don hang 123',
    'vnp_TxnRef' => '123'
];
$invalidInput = $invoice->applyVnpayResult('not-an-id', '1234500', '00', '00');
assertVnpay('invalid invoice identifiers are rejected', $invalidInput['result'] === 'invalid_input', $failures);

$missingInvoice = $invoice->applyVnpayResult('999999999', '1234500', '00', '00');
assertVnpay('unknown invoice identifiers are rejected', $missingInvoice['result'] === 'not_found', $failures);

$signature = VnpayLibrary::createSignature($sample, $secret);
$signedResponse = $sample + [
    'vnp_SecureHash' => $signature,
    'vnp_SecureHashType' => 'HmacSHA512'
];
assertVnpay('valid signed response verifies', VnpayLibrary::verifySignature($signedResponse, $secret), $failures);
assertVnpay(
    'local return URL matches the default application port',
    $vnp_Returnurl === 'http://127.0.0.1:8080/sell-shop-SPU/vnpay_php/vnpay_return.php',
    $failures
);
$tampered = $signedResponse;
$tampered['vnp_Amount'] = '1234501';
assertVnpay('tampered amount fails signature verification', !VnpayLibrary::verifySignature($tampered, $secret), $failures);

$paymentUrl = VnpayLibrary::buildPaymentUrl($sample, 'https://sandbox.example/pay', $secret);
$query = [];
parse_str((string)parse_url($paymentUrl, PHP_URL_QUERY), $query);
assertVnpay('payment URL amount is already expressed in minor units', ($query['vnp_Amount'] ?? '') === '1234500', $failures);
assertVnpay('payment URL contains a verifiable signature', VnpayLibrary::verifySignature($query, $secret), $failures);

$items = new M_lsMua();
$conn = $invoice->getConnection();
$productResult = $conn->query("SELECT MaSP, TenSP, MaTK FROM Products ORDER BY MaSP LIMIT 1");
$product = $productResult ? $productResult->fetch_assoc() : null;
$testOrders = [];

if (!$product) {
    fwrite(STDERR, "A seeded product is required for the VNPay flow test.\n");
    exit(2);
}

try {
    $successId = $invoice->createHoaDon((int)$product['MaTK'], 12345, 'Chờ thanh toán');
    $testOrders[] = $successId;
    $items->addLSMua($successId, (int)$product['MaTK'], $product['MaSP'], $product['TenSP'], 1, 12345, 'Chờ thanh toán');

    $success = $invoice->applyVnpayResult($successId, '1234500', '00', '00');
    assertVnpay('successful callback confirms pending invoice', $success['result'] === 'confirmed' && $success['paid'], $failures);

    $duplicate = $invoice->applyVnpayResult($successId, '1234500', '00', '00');
    assertVnpay('duplicate successful callback is idempotent', $duplicate['result'] === 'already_confirmed' && $duplicate['paid'], $failures);

    $stmt = $conn->prepare("SELECT h.Status, l.State FROM HoaDon h JOIN LS_Mua l ON l.MaHD = h.MaHD WHERE h.MaHD = ?");
    $stmt->bind_param('i', $successId);
    $stmt->execute();
    $paidOrder = $stmt->get_result()->fetch_assoc();
    assertVnpay('callback updates invoice and line-item status together', $paidOrder['Status'] === 'Đã thanh toán' && $paidOrder['State'] === 'Đang chuẩn bị hàng', $failures);

    $mismatchId = $invoice->createHoaDon((int)$product['MaTK'], 12345, 'Chờ thanh toán');
    $testOrders[] = $mismatchId;
    $mismatch = $invoice->applyVnpayResult($mismatchId, '1234501', '00', '00');
    assertVnpay('amount mismatch does not confirm invoice', $mismatch['result'] === 'invalid_amount', $failures);

    $failedId = $invoice->createHoaDon((int)$product['MaTK'], 12345, 'Chờ thanh toán');
    $testOrders[] = $failedId;
    $failed = $invoice->applyVnpayResult($failedId, '1234500', '24', '02');
    assertVnpay('failed gateway response records failed status', $failed['result'] === 'confirmed' && !$failed['paid'], $failures);

    $ipnId = $invoice->createHoaDon((int)$product['MaTK'], 12345, 'Chờ thanh toán');
    $testOrders[] = $ipnId;
    $items->addLSMua($ipnId, (int)$product['MaTK'], $product['MaSP'], $product['TenSP'], 1, 12345, 'Chờ thanh toán');

    $ipnParams = [
        'vnp_TmnCode' => $vnp_TmnCode,
        'vnp_TxnRef' => (string)$ipnId,
        'vnp_Amount' => '1234500',
        'vnp_ResponseCode' => '00',
        'vnp_TransactionStatus' => '00'
    ];
    $ipnParams['vnp_SecureHash'] = VnpayLibrary::createSignature($ipnParams, $vnp_HashSecret);
    $_GET = $ipnParams;
    ob_start();
    include 'vnpay_php/vnpay_ipn.php';
    $ipnReply = json_decode(ob_get_clean(), true);
    assertVnpay('IPN endpoint confirms a signed payment', ($ipnReply['RspCode'] ?? '') === '00', $failures);

    $_GET = $ipnParams;
    ob_start();
    include 'vnpay_php/vnpay_ipn.php';
    $duplicateReply = json_decode(ob_get_clean(), true);
    assertVnpay('IPN endpoint acknowledges duplicate callback', ($duplicateReply['RspCode'] ?? '') === '02', $failures);

    $invalidSignatureParams = $ipnParams;
    $invalidSignatureParams['vnp_SecureHash'] = 'invalid-signature';
    $invalidSignatureReply = runVnpayIpn($invalidSignatureParams);
    assertVnpay('IPN rejects invalid signatures', ($invalidSignatureReply['RspCode'] ?? '') === '97', $failures);

    $wrongMerchantParams = $ipnParams;
    $wrongMerchantParams['vnp_TmnCode'] = 'WRONGCODE';
    unset($wrongMerchantParams['vnp_SecureHash'], $wrongMerchantParams['vnp_SecureHashType']);
    $wrongMerchantParams['vnp_SecureHash'] = VnpayLibrary::createSignature($wrongMerchantParams, $vnp_HashSecret);
    $wrongMerchantReply = runVnpayIpn($wrongMerchantParams);
    assertVnpay('IPN rejects a correctly signed request from another merchant', ($wrongMerchantReply['RspCode'] ?? '') === '97', $failures);

    $emptyRequestReply = runVnpayIpn([]);
    assertVnpay('IPN rejects a request without payment parameters', ($emptyRequestReply['RspCode'] ?? '') === '99', $failures);

} finally {
    if ($testOrders) {
        $stmt = $conn->prepare("DELETE FROM HoaDon WHERE MaHD = ?");
        foreach ($testOrders as $testOrder) {
            $stmt->bind_param('i', $testOrder);
            $stmt->execute();
        }
    }
    $items->close();
    $invoice->close();
    if (file_exists($testSecretFile)) {
        unlink($testSecretFile);
    }
    if ($previousAppBaseUrl === false) {
        putenv('APP_BASE_URL');
    } else {
        putenv('APP_BASE_URL=' . $previousAppBaseUrl);
    }
    if ($previousSecretFile === false) {
        putenv('VNPAY_SECRET_FILE');
    } else {
        putenv('VNPAY_SECRET_FILE=' . $previousSecretFile);
    }
}

echo "\nVNPay flow tests: " . ($failures === 0 ? 'ALL PASSED' : "$failures FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
