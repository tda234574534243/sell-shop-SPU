<?php
require_once __DIR__ . '/../helper/vnpay_secrets.php';

function assertVnpaySecretSettings($label, $condition)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$secretFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vnpay-secret-test-' . bin2hex(random_bytes(8)) . '.json';
$previousSecretFile = getenv('VNPAY_SECRET_FILE');
$previousTmnCode = getenv('VNPAY_TMN_CODE');
$previousHashSecret = getenv('VNPAY_HASH_SECRET');

try {
    putenv('VNPAY_SECRET_FILE=' . $secretFile);
    putenv('VNPAY_TMN_CODE=test-env-tmn');
    putenv('VNPAY_HASH_SECRET=test-env-secret');

    $credentials = vnpay_get_credentials();
    assertVnpaySecretSettings(
        'Environment credentials should be used when no admin credentials are saved.',
        $credentials['tmn_code'] === 'test-env-tmn' && $credentials['hash_secret'] === 'test-env-secret'
    );

    vnpay_save_credentials('test-admin-tmn', 'test-admin-secret');
    $credentials = vnpay_get_credentials();
    assertVnpaySecretSettings(
        'Admin credentials should override environment credentials.',
        $credentials['tmn_code'] === 'test-admin-tmn' && $credentials['hash_secret'] === 'test-admin-secret'
    );
    assertVnpaySecretSettings('Admin credentials should be marked as saved.', vnpay_has_saved_credentials());

    vnpay_clear_saved_credentials();
    $credentials = vnpay_get_credentials();
    assertVnpaySecretSettings(
        'Environment credentials should be used after clearing admin credentials.',
        $credentials['tmn_code'] === 'test-env-tmn' && $credentials['hash_secret'] === 'test-env-secret'
    );
    assertVnpaySecretSettings('Cleared admin credentials should no longer exist.', !vnpay_has_saved_credentials());

    try {
        vnpay_save_credentials('test-admin-tmn', '');
        throw new RuntimeException('Partial credentials should be rejected.');
    } catch (InvalidArgumentException $e) {
        assertVnpaySecretSettings('Partial credentials should be rejected.', true);
    }

    echo "VNPay secret settings tests passed.\n";
} finally {
    if (file_exists($secretFile)) {
        unlink($secretFile);
    }

    if ($previousSecretFile === false) {
        putenv('VNPAY_SECRET_FILE');
    } else {
        putenv('VNPAY_SECRET_FILE=' . $previousSecretFile);
    }

    if ($previousTmnCode === false) {
        putenv('VNPAY_TMN_CODE');
    } else {
        putenv('VNPAY_TMN_CODE=' . $previousTmnCode);
    }

    if ($previousHashSecret === false) {
        putenv('VNPAY_HASH_SECRET');
    } else {
        putenv('VNPAY_HASH_SECRET=' . $previousHashSecret);
    }
}
