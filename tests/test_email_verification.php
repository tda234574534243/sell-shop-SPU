<?php
require_once __DIR__ . '/../helper/email_verification.php';

function assertEmailVerification($label, $condition)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$previousRequired = getenv('EMAIL_VERIFICATION_REQUIRED');
$previousBaseUrl = getenv('APP_BASE_URL');
$previousHttpHost = $_SERVER['HTTP_HOST'] ?? null;
$previousScriptName = $_SERVER['SCRIPT_NAME'] ?? null;

try {
    putenv('EMAIL_VERIFICATION_REQUIRED');
    assertEmailVerification('Email verification should be required when unset.', email_verification_is_required());

    putenv('EMAIL_VERIFICATION_REQUIRED=false');
    assertEmailVerification('Explicit false should disable mandatory verification.', !email_verification_is_required());

    putenv('EMAIL_VERIFICATION_REQUIRED=true');
    assertEmailVerification('Explicit true should require verification.', email_verification_is_required());

    putenv('EMAIL_VERIFICATION_REQUIRED=maybe');
    $invalidPolicyRejected = false;
    try {
        email_verification_is_required();
    } catch (RuntimeException $e) {
        $invalidPolicyRejected = true;
    }
    assertEmailVerification('Invalid verification policy values should be rejected.', $invalidPolicyRejected);

    putenv('EMAIL_VERIFICATION_REQUIRED=true');
    assertEmailVerification(
        'An unverified regular account should require verification when enabled.',
        email_account_requires_verification(['LevelID' => 0, 'Verified' => 0], true)
    );
    assertEmailVerification(
        'An unverified admin account should not be blocked.',
        !email_account_requires_verification(['LevelID' => 1, 'Verified' => 0], true)
    );
    assertEmailVerification(
        'A verified regular account should not be blocked.',
        !email_account_requires_verification(['LevelID' => 0, 'Verified' => 1], true)
    );
    assertEmailVerification(
        'An unverified regular account should be allowed when the policy is disabled.',
        !email_account_requires_verification(['LevelID' => 0, 'Verified' => 0], false)
    );

    putenv('APP_BASE_URL=http://localhost:8000/sell-shop-SPU/');
    assertEmailVerification(
        'Verification links should honor the configured public port and app path.',
        email_build_verification_url(str_repeat('a', 32))
            === 'http://localhost:8000/sell-shop-SPU/redis/verify.php?token=' . str_repeat('a', 32)
    );

    $invalidTokenRejected = false;
    try {
        email_build_verification_url('invalid');
    } catch (InvalidArgumentException $e) {
        $invalidTokenRejected = true;
    }
    assertEmailVerification('Malformed verification tokens should be rejected.', $invalidTokenRejected);

    putenv('APP_BASE_URL=http://localhost:8000/path?next=bad');
    $invalidBaseUrlRejected = false;
    try {
        email_get_app_base_url();
    } catch (RuntimeException $e) {
        $invalidBaseUrlRejected = true;
    }
    assertEmailVerification('Configured base URLs with a query string should be rejected.', $invalidBaseUrlRejected);

    putenv('APP_BASE_URL');
    $_SERVER['HTTP_HOST'] = 'localhost:8000';
    $_SERVER['SCRIPT_NAME'] = '/sell-shop-SPU/controller/c_signUp.php';
    assertEmailVerification(
        'Verification links should preserve the current host port when no base URL is configured.',
        email_build_verification_url(str_repeat('b', 32))
            === 'http://localhost:8000/sell-shop-SPU/redis/verify.php?token=' . str_repeat('b', 32)
    );

    echo "Email verification tests passed.\n";
} finally {
    if ($previousRequired === false) {
        putenv('EMAIL_VERIFICATION_REQUIRED');
    } else {
        putenv('EMAIL_VERIFICATION_REQUIRED=' . $previousRequired);
    }
    if ($previousBaseUrl === false) {
        putenv('APP_BASE_URL');
    } else {
        putenv('APP_BASE_URL=' . $previousBaseUrl);
    }
    if ($previousHttpHost === null) {
        unset($_SERVER['HTTP_HOST']);
    } else {
        $_SERVER['HTTP_HOST'] = $previousHttpHost;
    }
    if ($previousScriptName === null) {
        unset($_SERVER['SCRIPT_NAME']);
    } else {
        $_SERVER['SCRIPT_NAME'] = $previousScriptName;
    }
}
