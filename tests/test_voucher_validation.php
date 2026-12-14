<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
chdir(__DIR__ . '/..');

require_once 'model/m_voucher.php';

$model = new M_voucher();
$conn = $model->getConnection();
$prefix = 'TEST_VOUCHER_' . bin2hex(random_bytes(6)) . '_';
$codes = [
    'valid' => $prefix . 'VALID',
    'expired' => $prefix . 'EXPIRED',
    'future' => $prefix . 'FUTURE',
    'exhausted' => $prefix . 'EXHAUSTED',
    'unlimited' => $prefix . 'UNLIMITED',
    'missing' => $prefix . 'MISSING'
];

function checkVoucherTest($label, $condition, &$failures) {
    if ($condition) {
        echo "[PASS] $label\n";
    } else {
        echo "[FAIL] $label\n";
        $failures++;
    }
}

$failures = 0;
try {
    $conn->begin_transaction();
    foreach ($codes as $type => $code) {
        if ($type === 'missing') {
            continue;
        }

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
        } elseif ($type === 'unlimited') {
            $quantity = null;
        }

        $stmt = $conn->prepare(
            "INSERT INTO Vouchers (Code, DiscountPercent, ValidFrom, ValidTo, Quantity)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sissi', $code, $discount, $validFrom, $validTo, $quantity);
        $stmt->execute();
    }

    $expired = $model->validateCode($codes['expired']);
    checkVoucherTest('expired voucher is rejected', !$expired['valid'] && $expired['reason'] === 'expired', $failures);

    $future = $model->validateCode($codes['future']);
    checkVoucherTest('future voucher is rejected', !$future['valid'] && $future['reason'] === 'not_started', $failures);

    $exhausted = $model->validateCode($codes['exhausted']);
    checkVoucherTest('zero quantity voucher is rejected', !$exhausted['valid'] && $exhausted['reason'] === 'exhausted', $failures);

    $missing = $model->validateCode($codes['missing']);
    checkVoucherTest('unknown voucher is rejected', !$missing['valid'] && $missing['reason'] === 'not_found', $failures);

    $valid = $model->validateCode($codes['valid']);
    checkVoucherTest('valid voucher passes validation', $valid['valid'], $failures);

    $consumed = $model->consumeCode($codes['valid']);
    checkVoucherTest('valid voucher can be consumed', $consumed['valid'], $failures);

    $stmt = $conn->prepare("SELECT Quantity FROM Vouchers WHERE Code = ?");
    $stmt->bind_param('s', $codes['valid']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    checkVoucherTest('consuming voucher decrements quantity', intval($row['Quantity']) === 1, $failures);

    $unlimited = $model->consumeCode($codes['unlimited']);
    checkVoucherTest('unlimited voucher can be consumed', $unlimited['valid'], $failures);
    $stmt = $conn->prepare("SELECT Quantity FROM Vouchers WHERE Code = ?");
    $stmt->bind_param('s', $codes['unlimited']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    checkVoucherTest('unlimited voucher quantity stays NULL', $row['Quantity'] === null, $failures);
} finally {
    $conn->rollback();
    $model->close();
}

echo "\nVoucher validation tests: " . ($failures === 0 ? 'ALL PASSED' : "$failures FAILED") . "\n";
exit($failures === 0 ? 0 : 1);
