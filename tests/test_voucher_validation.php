<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
chdir(__DIR__ . '/..');

require_once 'model/m_voucher.php';

$model = new M_voucher();
$conn = $model->getConnection();
$prefix = 'TEST_VOUCHER_' . time() . '_';
$codes = [
    'valid' => $prefix . 'VALID',
    'expired' => $prefix . 'EXPIRED',
    'future' => $prefix . 'FUTURE',
    'exhausted' => $prefix . 'EXHAUSTED'
];

$conn->begin_transaction();
foreach ($codes as $type => $code) {
    $discount = 10;
    $validFrom = null;
    $validTo = null;
    $quantity = 2;

    if ($type === 'expired') {
        $validTo = '2020-01-01';
    } elseif ($type === 'future') {
        $validFrom = '2099-01-01';
    } elseif ($type === 'exhausted') {
        $quantity = 0;
    }

    $stmt = $conn->prepare(
        "INSERT INTO Vouchers (Code, DiscountPercent, ValidFrom, ValidTo, Quantity)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sissi', $code, $discount, $validFrom, $validTo, $quantity);
    $stmt->execute();
}
$conn->commit();

$failures = 0;

function checkVoucherTest($label, $condition, &$failures) {
    if ($condition) {
        echo "[PASS] $label\n";
    } else {
        echo "[FAIL] $label\n";
        $failures++;
    }
}

$expired = $model->validateCode($codes['expired']);
checkVoucherTest('expired voucher is rejected', !$expired['valid'] && $expired['reason'] === 'expired', $failures);

$future = $model->validateCode($codes['future']);
checkVoucherTest('future voucher is rejected', !$future['valid'] && $future['reason'] === 'not_started', $failures);

$exhausted = $model->validateCode($codes['exhausted']);
checkVoucherTest('zero quantity voucher is rejected', !$exhausted['valid'] && $exhausted['reason'] === 'exhausted', $failures);

$valid = $model->validateCode($codes['valid']);
checkVoucherTest('valid voucher passes validation', $valid['valid'], $failures);

$consumed = $model->consumeCode($codes['valid']);
checkVoucherTest('valid voucher is consumed once', $consumed['valid'], $failures);

$stmt = $conn->prepare("SELECT Quantity FROM Vouchers WHERE Code = ?");
$stmt->bind_param('s', $codes['valid']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
checkVoucherTest('quantity decreases from 2 to 1', intval($row['Quantity']) === 1, $failures);

$stmt = $conn->prepare("DELETE FROM Vouchers WHERE Code LIKE ?");
$like = $prefix . '%';
$stmt->bind_param('s', $like);
$stmt->execute();

$model->close();

echo "\nVoucher validation tests: " . ($failures === 0 ? 'ALL PASSED' : "$failures FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
