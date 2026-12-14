<?php
require_once __DIR__ . '/../helper/email_settings.php';

function assertEmailSettings($label, $condition)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

$secretFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'email-secret-test-' . bin2hex(random_bytes(8)) . '.json';
$previousSecretFile = getenv('EMAIL_SECRET_FILE');
$previousUsername = getenv('EMAIL_SMTP_USERNAME');
$previousPassword = getenv('EMAIL_SMTP_PASSWORD');
$previousDocumentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
$testDocumentRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'email-secret-webroot-' . bin2hex(random_bytes(8));

try {
    putenv('EMAIL_SECRET_FILE=' . $secretFile);
    putenv('EMAIL_SMTP_USERNAME=environment@gmail.com');
    putenv('EMAIL_SMTP_PASSWORD=abcdefghijklmnop');

    $settings = email_get_smtp_settings();
    assertEmailSettings(
        'Environment credentials should be used when no admin credentials are saved.',
        $settings['username'] === 'environment@gmail.com'
            && $settings['password'] === 'abcdefghijklmnop'
    );

    email_save_credentials('admin@gmail.com', 'abcd efgh ijkl mnop');
    $settings = email_get_smtp_settings();
    assertEmailSettings(
        'Admin credentials should override environment credentials.',
        $settings['username'] === 'admin@gmail.com'
            && $settings['password'] === 'abcdefghijklmnop'
            && $settings['from_email'] === 'admin@gmail.com'
    );
    assertEmailSettings('Saved App Password should be reported.', email_has_saved_app_password());

    try {
        email_validate_app_password('too-short');
        throw new RuntimeException('Invalid App Password length should be rejected.');
    } catch (InvalidArgumentException $e) {
        assertEmailSettings('Invalid App Password length should be rejected.', true);
    }

    email_clear_saved_credentials();
    $settings = email_get_smtp_settings();
    assertEmailSettings(
        'Environment credentials should be used after clearing saved credentials.',
        $settings['username'] === 'environment@gmail.com'
            && $settings['password'] === 'abcdefghijklmnop'
    );
    assertEmailSettings('Cleared credentials should no longer exist.', !email_has_saved_app_password());

    putenv('EMAIL_SMTP_USERNAME');
    putenv('EMAIL_SMTP_PASSWORD');
    require_once __DIR__ . '/../redis/email_helper.php';
    $emailHelper = new EmailHelper();
    assertEmailSettings(
        'Email delivery should fail explicitly when Gmail credentials are not configured.',
        $emailHelper->send('test@example.invalid', 'Test', 'Test') === false
    );

    mkdir($testDocumentRoot, 0750, true);
    $_SERVER['DOCUMENT_ROOT'] = $testDocumentRoot;
    putenv('EMAIL_SECRET_FILE=' . $testDocumentRoot . DIRECTORY_SEPARATOR . 'secret.json');
    $rejectedWebRootPath = false;
    try {
        email_save_credentials('admin@gmail.com', 'abcdefghijklmnop');
    } catch (RuntimeException $e) {
        $rejectedWebRootPath = true;
    }
    assertEmailSettings('Secret files inside the document root should be rejected.', $rejectedWebRootPath);

    echo "Email settings tests passed.\n";
} finally {
    if (file_exists($secretFile)) {
        unlink($secretFile);
    }
    if (isset($testDocumentRoot) && is_dir($testDocumentRoot)) {
        $insideDocumentRootSecret = $testDocumentRoot . DIRECTORY_SEPARATOR . 'secret.json';
        if (file_exists($insideDocumentRootSecret)) {
            unlink($insideDocumentRootSecret);
        }
        rmdir($testDocumentRoot);
    }
    if ($previousDocumentRoot === null) {
        unset($_SERVER['DOCUMENT_ROOT']);
    } else {
        $_SERVER['DOCUMENT_ROOT'] = $previousDocumentRoot;
    }

    if ($previousSecretFile === false) {
        putenv('EMAIL_SECRET_FILE');
    } else {
        putenv('EMAIL_SECRET_FILE=' . $previousSecretFile);
    }

    if ($previousUsername === false) {
        putenv('EMAIL_SMTP_USERNAME');
    } else {
        putenv('EMAIL_SMTP_USERNAME=' . $previousUsername);
    }

    if ($previousPassword === false) {
        putenv('EMAIL_SMTP_PASSWORD');
    } else {
        putenv('EMAIL_SMTP_PASSWORD=' . $previousPassword);
    }
}
