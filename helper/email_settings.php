<?php

function email_secret_file_path()
{
    $configuredPath = getenv('EMAIL_SECRET_FILE');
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
            throw new RuntimeException('EMAIL_SECRET_FILE phải là đường dẫn tuyệt đối.');
        }

        return $configuredPath;
    }

    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'sell-shop-spu-email-secrets.json';
}

function email_assert_secret_file_outside_document_root($path)
{
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $resolvedRoot = is_string($documentRoot) && $documentRoot !== ''
        ? realpath($documentRoot)
        : false;
    $resolvedDirectory = realpath(dirname($path));

    if ($resolvedRoot === false || $resolvedDirectory === false) {
        return;
    }

    $rootPrefix = rtrim($resolvedRoot, '\\/') . DIRECTORY_SEPARATOR;
    $directoryPrefix = rtrim($resolvedDirectory, '\\/') . DIRECTORY_SEPARATOR;
    $isInsideDocumentRoot = DIRECTORY_SEPARATOR === '\\'
        ? strncasecmp($directoryPrefix, $rootPrefix, strlen($rootPrefix)) === 0
        : strncmp($directoryPrefix, $rootPrefix, strlen($rootPrefix)) === 0;

    if ($isInsideDocumentRoot) {
        throw new RuntimeException('Tệp bí mật Gmail phải được lưu ngoài web root.');
    }
}

function email_validate_gmail_address($address)
{
    if (
        !is_string($address)
        || strlen(trim($address)) > 254
        || preg_match('/[\x00-\x1F\x7F]/', $address)
        || filter_var(trim($address), FILTER_VALIDATE_EMAIL) === false
    ) {
        throw new InvalidArgumentException('Địa chỉ Gmail không hợp lệ.');
    }

    return trim($address);
}

function email_validate_app_password($appPassword)
{
    if (!is_string($appPassword) || preg_match('/[\x00-\x1F\x7F]/', $appPassword)) {
        throw new InvalidArgumentException('Google App Password không hợp lệ.');
    }

    $appPassword = str_replace(' ', '', trim($appPassword));
    if (!preg_match('/^[A-Za-z0-9]{16}$/D', $appPassword)) {
        throw new InvalidArgumentException('Google App Password phải có 16 ký tự.');
    }

    return $appPassword;
}

function email_read_saved_credentials()
{
    $path = email_secret_file_path();
    if (!file_exists($path)) {
        return null;
    }

    email_assert_secret_file_outside_document_root($path);

    $contents = @file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Không thể đọc cấu hình email bí mật.');
    }

    $credentials = json_decode($contents, true);
    if (
        !is_array($credentials)
        || !isset($credentials['gmail_address'], $credentials['app_password'])
        || !is_string($credentials['gmail_address'])
        || !is_string($credentials['app_password'])
    ) {
        throw new RuntimeException('Cấu hình email bí mật không hợp lệ.');
    }

    try {
        return [
            'gmail_address' => email_validate_gmail_address($credentials['gmail_address']),
            'app_password' => email_validate_app_password($credentials['app_password'])
        ];
    } catch (InvalidArgumentException $e) {
        throw new RuntimeException('Cấu hình email bí mật không hợp lệ.', 0, $e);
    }
}

function email_get_current_gmail_address()
{
    $credentials = email_read_saved_credentials();
    if ($credentials !== null) {
        return $credentials['gmail_address'];
    }

    $environmentAddress = getenv('EMAIL_SMTP_USERNAME');
    return is_string($environmentAddress) ? trim($environmentAddress) : '';
}

function email_has_saved_app_password()
{
    return email_read_saved_credentials() !== null;
}

function email_has_environment_credentials()
{
    $username = getenv('EMAIL_SMTP_USERNAME');
    $password = getenv('EMAIL_SMTP_PASSWORD');

    return is_string($username)
        && trim($username) !== ''
        && is_string($password)
        && trim($password) !== '';
}

function email_get_smtp_settings()
{
    $configPath = __DIR__ . '/../redis/email_smtp_config.php';
    $config = file_exists($configPath) ? include $configPath : [];
    if (!is_array($config)) {
        throw new RuntimeException('Cấu hình SMTP cơ bản không hợp lệ.');
    }

    $credentials = email_read_saved_credentials();
    $environmentAddress = getenv('EMAIL_SMTP_USERNAME');
    $environmentPassword = getenv('EMAIL_SMTP_PASSWORD');
    $username = $credentials !== null
        ? $credentials['gmail_address']
        : (is_string($environmentAddress) ? trim($environmentAddress) : '');
    $password = $credentials !== null
        ? $credentials['app_password']
        : (is_string($environmentPassword) ? trim($environmentPassword) : '');

    $config['username'] = $username;
    $config['password'] = $password;
    $config['from_email'] = $username !== ''
        ? $username
        : ($config['from_email'] ?? 'no-reply@example.com');

    return $config;
}

function email_save_credentials($gmailAddress, $appPassword)
{
    $gmailAddress = email_validate_gmail_address($gmailAddress);
    $appPassword = email_validate_app_password($appPassword);
    $path = email_secret_file_path();
    $directory = dirname($path);

    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu cấu hình email bí mật.');
    }
    email_assert_secret_file_outside_document_root($path);

    $json = json_encode([
        'gmail_address' => $gmailAddress,
        'app_password' => $appPassword
    ], JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Không thể mã hóa cấu hình email bí mật.');
    }

    $temporaryPath = @tempnam($directory, '.email-secret-');
    if ($temporaryPath === false) {
        throw new RuntimeException('Không thể tạo tệp cấu hình email tạm thời.');
    }

    try {
        if (@file_put_contents($temporaryPath, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Không thể ghi cấu hình email bí mật.');
        }

        if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($temporaryPath, 0600)) {
            throw new RuntimeException('Không thể giới hạn quyền đọc cấu hình email bí mật.');
        }

        if (DIRECTORY_SEPARATOR === '\\' && file_exists($path) && !@unlink($path)) {
            throw new RuntimeException('Không thể thay thế cấu hình email bí mật.');
        }

        if (!@rename($temporaryPath, $path)) {
            throw new RuntimeException('Không thể lưu cấu hình email bí mật.');
        }
    } finally {
        if (file_exists($temporaryPath)) {
            @unlink($temporaryPath);
        }
    }
}

function email_clear_saved_credentials()
{
    $path = email_secret_file_path();
    if (file_exists($path) && !@unlink($path)) {
        throw new RuntimeException('Không thể xóa cấu hình email đã lưu.');
    }
}
