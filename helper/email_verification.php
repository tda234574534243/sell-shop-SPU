<?php

function email_verification_is_required()
{
    $value = getenv('EMAIL_VERIFICATION_REQUIRED');
    if ($value === false || trim($value) === '') {
        return true;
    }

    $required = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($required === null) {
        throw new RuntimeException('EMAIL_VERIFICATION_REQUIRED phải là true hoặc false.');
    }

    return $required;
}

function email_account_requires_verification(array $account, bool $verificationRequired)
{
    return $verificationRequired
        && (int)($account['LevelID'] ?? 0) !== 1
        && array_key_exists('Verified', $account)
        && (int)$account['Verified'] === 0;
}

function email_get_app_base_url()
{
    $configuredUrl = getenv('APP_BASE_URL');
    if (is_string($configuredUrl) && trim($configuredUrl) !== '') {
        $baseUrl = trim($configuredUrl);
        $parts = parse_url($baseUrl);
        if (
            $parts === false
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || preg_match('/[\r\n]/', $baseUrl)
        ) {
            throw new RuntimeException('APP_BASE_URL phải là URL http(s) hợp lệ, không có query hoặc fragment.');
        }

        return rtrim($baseUrl, '/');
    }

    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    if (!is_string($host) || $host === '' || preg_match('/[\r\n\/?#]/', $host)) {
        throw new RuntimeException('Không thể xác định host hợp lệ để tạo liên kết xác thực.');
    }

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $basePath = is_string($scriptName) && $scriptName !== ''
        ? dirname(dirname($scriptName))
        : '';
    if ($basePath === '.' || $basePath === DIRECTORY_SEPARATOR) {
        $basePath = '';
    }

    return $scheme . '://' . $host . rtrim(str_replace('\\', '/', $basePath), '/');
}

function email_build_verification_url($token)
{
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/i', $token)) {
        throw new InvalidArgumentException('Token xác thực email không hợp lệ.');
    }

    return email_get_app_base_url() . '/redis/verify.php?token=' . rawurlencode($token);
}
