<?php

function vnpay_secret_file_path()
{
    $configuredPath = getenv('VNPAY_SECRET_FILE');
    if (is_string($configuredPath) && trim($configuredPath) !== '') {
        $configuredPath = trim($configuredPath);
        $isAbsolute = DIRECTORY_SEPARATOR === '\\'
            ? (
                (strlen($configuredPath) >= 3
                    && ctype_alpha($configuredPath[0])
                    && $configuredPath[1] === ':'
                    && in_array($configuredPath[2], ['\\', '/'], true))
                || substr($configuredPath, 0, 2) === '\\\\'
            )
            : substr($configuredPath, 0, 1) === '/';

        if (!$isAbsolute) {
            throw new RuntimeException('VNPAY_SECRET_FILE phải là đường dẫn tuyệt đối.');
        }

        return $configuredPath;
    }

    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'sell-shop-spu-vnpay-secrets.json';
}

function vnpay_read_saved_credentials()
{
    $path = vnpay_secret_file_path();
    if (!file_exists($path)) {
        return null;
    }

    $contents = @file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Không thể đọc cấu hình bí mật của VNPay.');
    }

    $credentials = json_decode($contents, true);
    if (
        !is_array($credentials)
        || !isset($credentials['tmn_code'], $credentials['hash_secret'])
        || !is_string($credentials['tmn_code'])
        || !is_string($credentials['hash_secret'])
        || trim($credentials['tmn_code']) === ''
        || trim($credentials['hash_secret']) === ''
    ) {
        throw new RuntimeException('Cấu hình bí mật của VNPay không hợp lệ.');
    }

    return [
        'tmn_code' => trim($credentials['tmn_code']),
        'hash_secret' => trim($credentials['hash_secret'])
    ];
}

function vnpay_get_credentials()
{
    $savedCredentials = vnpay_read_saved_credentials();
    if ($savedCredentials !== null) {
        return $savedCredentials;
    }

    $tmnCode = getenv('VNPAY_TMN_CODE');
    $hashSecret = getenv('VNPAY_HASH_SECRET');

    return [
        'tmn_code' => is_string($tmnCode) ? trim($tmnCode) : '',
        'hash_secret' => is_string($hashSecret) ? trim($hashSecret) : ''
    ];
}

function vnpay_has_saved_credentials()
{
    return vnpay_read_saved_credentials() !== null;
}

function vnpay_has_environment_credentials()
{
    $tmnCode = getenv('VNPAY_TMN_CODE');
    $hashSecret = getenv('VNPAY_HASH_SECRET');

    return is_string($tmnCode)
        && trim($tmnCode) !== ''
        && is_string($hashSecret)
        && trim($hashSecret) !== '';
}

function vnpay_validate_credential($credential, $label)
{
    if (
        !is_string($credential)
        || strlen(trim($credential)) > 256
        || preg_match('/[\x00-\x1F\x7F]/', $credential)
    ) {
        throw new InvalidArgumentException($label . ' không hợp lệ.');
    }

    return trim($credential);
}

function vnpay_save_credentials($tmnCode, $hashSecret)
{
    $tmnCode = vnpay_validate_credential($tmnCode, 'Terminal Code');
    $hashSecret = vnpay_validate_credential($hashSecret, 'Secret Key');
    if ($tmnCode === '' || $hashSecret === '') {
        throw new InvalidArgumentException('Cần nhập cả Terminal Code và Secret Key.');
    }

    $path = vnpay_secret_file_path();
    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu cấu hình bí mật của VNPay.');
    }

    $json = json_encode([
        'tmn_code' => $tmnCode,
        'hash_secret' => $hashSecret
    ], JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Không thể mã hóa cấu hình bí mật của VNPay.');
    }

    $temporaryPath = @tempnam($directory, '.vnpay-secret-');
    if ($temporaryPath === false) {
        throw new RuntimeException('Không thể tạo tệp cấu hình bí mật tạm thời.');
    }

    try {
        if (@file_put_contents($temporaryPath, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Không thể ghi cấu hình bí mật của VNPay.');
        }

        if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($temporaryPath, 0640)) {
            throw new RuntimeException('Không thể giới hạn quyền truy cập cấu hình bí mật của VNPay.');
        }

        if (DIRECTORY_SEPARATOR === '\\' && file_exists($path) && !@unlink($path)) {
            throw new RuntimeException('Không thể thay thế cấu hình bí mật của VNPay.');
        }

        if (!@rename($temporaryPath, $path)) {
            throw new RuntimeException('Không thể lưu cấu hình bí mật của VNPay.');
        }
    } finally {
        if (file_exists($temporaryPath)) {
            @unlink($temporaryPath);
        }
    }
}

function vnpay_clear_saved_credentials()
{
    $path = vnpay_secret_file_path();
    if (file_exists($path) && !@unlink($path)) {
        throw new RuntimeException('Không thể xóa cấu hình bí mật của VNPay.');
    }
}
