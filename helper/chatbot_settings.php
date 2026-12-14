<?php

function chatbot_settings_path()
{
    return __DIR__ . '/../chatbot_settings.json';
}

function chatbot_secret_file_path()
{
    $configuredPath = getenv('CHATBOT_SECRET_FILE');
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
            throw new RuntimeException('CHATBOT_SECRET_FILE phải là đường dẫn tuyệt đối.');
        }

        return $configuredPath;
    }

    return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'sell-shop-spu-chatbot-secret.json';
}

function chatbot_read_saved_api_key()
{
    $path = chatbot_secret_file_path();
    if (!file_exists($path)) {
        return null;
    }

    $contents = @file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Không thể đọc cấu hình bí mật của chatbot.');
    }

    $secrets = json_decode($contents, true);
    if (!is_array($secrets) || !isset($secrets['gemini_api_key']) || !is_string($secrets['gemini_api_key'])) {
        throw new RuntimeException('Cấu hình bí mật của chatbot không hợp lệ.');
    }

    return trim($secrets['gemini_api_key']);
}

function chatbot_get_api_key()
{
    $savedApiKey = chatbot_read_saved_api_key();
    if (is_string($savedApiKey) && $savedApiKey !== '') {
        return $savedApiKey;
    }

    $environmentApiKey = getenv('GEMINI_API_KEY');
    return is_string($environmentApiKey) ? trim($environmentApiKey) : '';
}

function chatbot_has_saved_api_key()
{
    $savedApiKey = chatbot_read_saved_api_key();
    return is_string($savedApiKey) && $savedApiKey !== '';
}

function chatbot_validate_api_key($apiKey)
{
    if (!is_string($apiKey)) {
        throw new InvalidArgumentException('Gemini API key không hợp lệ.');
    }

    $apiKey = trim($apiKey);
    if (strlen($apiKey) > 4096 || preg_match('/[\x00-\x1F\x7F]/', $apiKey)) {
        throw new InvalidArgumentException('Gemini API key không hợp lệ.');
    }

    return $apiKey;
}

function chatbot_save_api_key($apiKey)
{
    $apiKey = chatbot_validate_api_key($apiKey);
    if ($apiKey === '') {
        return;
    }

    $path = chatbot_secret_file_path();
    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu cấu hình bí mật của chatbot.');
    }

    $json = json_encode(['gemini_api_key' => $apiKey], JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Không thể mã hóa cấu hình bí mật của chatbot.');
    }

    $temporaryPath = @tempnam($directory, '.chatbot-secret-');
    if ($temporaryPath === false) {
        throw new RuntimeException('Không thể tạo tệp cấu hình bí mật tạm thời.');
    }

    try {
        if (@file_put_contents($temporaryPath, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Không thể ghi cấu hình bí mật của chatbot.');
        }

        if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($temporaryPath, 0640)) {
            throw new RuntimeException('Không thể giới hạn quyền truy cập cấu hình bí mật của chatbot.');
        }

        if (DIRECTORY_SEPARATOR === '\\' && file_exists($path) && !@unlink($path)) {
            throw new RuntimeException('Không thể thay thế cấu hình bí mật của chatbot.');
        }

        if (!@rename($temporaryPath, $path)) {
            throw new RuntimeException('Không thể lưu cấu hình bí mật của chatbot.');
        }
    } finally {
        if (file_exists($temporaryPath)) {
            @unlink($temporaryPath);
        }
    }
}

function chatbot_clear_saved_api_key()
{
    $path = chatbot_secret_file_path();
    if (file_exists($path) && !@unlink($path)) {
        throw new RuntimeException('Không thể xóa cấu hình bí mật của chatbot.');
    }
}

function chatbot_load_settings()
{
    $settings = [
        'chat_api_url' => getenv('CHATBOT_CHAT_API_URL') ?: 'http://localhost:3000/api/chat',
        'history_api_url' => getenv('CHATBOT_HISTORY_API_URL')
            ?: (getenv('CHATBOT_API_URL') ?: 'http://localhost:3000/api/history')
    ];
    $path = chatbot_settings_path();

    if (!file_exists($path)) {
        return $settings;
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Không thể đọc cấu hình chatbot.');
    }

    $savedSettings = json_decode($contents, true);
    if (!is_array($savedSettings)) {
        throw new RuntimeException('Tệp cấu hình chatbot không phải JSON hợp lệ.');
    }

    $settings = array_merge($settings, $savedSettings);
    $settings['chat_api_url'] = chatbot_validate_api_url($settings['chat_api_url'], 'URL API chat');
    $settings['history_api_url'] = chatbot_validate_api_url($settings['history_api_url'], 'URL API lịch sử');

    return $settings;
}

function chatbot_validate_api_url($url, $fieldName)
{
    if (!is_string($url)) {
        throw new InvalidArgumentException($fieldName . ' không hợp lệ.');
    }

    $url = trim($url);
    $parts = parse_url($url);

    if (
        $url === ''
        || filter_var($url, FILTER_VALIDATE_URL) === false
        || !is_array($parts)
        || empty($parts['scheme'])
        || empty($parts['host'])
        || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
    ) {
        throw new InvalidArgumentException($fieldName . ' không hợp lệ.');
    }

    $host = strtolower($parts['host']);
    $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    if (strtolower($parts['scheme']) !== 'https' && !$isLocalHost) {
        throw new InvalidArgumentException($fieldName . ' phải sử dụng HTTPS.');
    }

    if (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535)) {
        throw new InvalidArgumentException($fieldName . ' có cổng không hợp lệ.');
    }

    return $url;
}

function chatbot_save_settings($chatApiUrl, $historyApiUrl)
{
    $settings = [
        'chat_api_url' => chatbot_validate_api_url($chatApiUrl, 'URL API chat'),
        'history_api_url' => chatbot_validate_api_url($historyApiUrl, 'URL API lịch sử')
    ];
    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents(chatbot_settings_path(), $json . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('Không thể lưu cấu hình chatbot.');
    }

    return $settings;
}
