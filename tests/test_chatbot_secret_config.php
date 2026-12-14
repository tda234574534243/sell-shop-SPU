<?php
require_once __DIR__ . '/../helper/chatbot_settings.php';

function chatbot_test_assert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$secretFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'chatbot-secret-test-' . bin2hex(random_bytes(8)) . '.json';
$previousSecretFile = getenv('CHATBOT_SECRET_FILE');
$previousApiKey = getenv('GEMINI_API_KEY');

try {
    putenv('CHATBOT_SECRET_FILE=' . $secretFile);
    putenv('GEMINI_API_KEY=test-env-key-not-real');

    chatbot_test_assert(chatbot_get_api_key() === 'test-env-key-not-real', 'Environment fallback was not read.');

    chatbot_save_api_key('test-admin-key-not-real');
    chatbot_test_assert(chatbot_has_saved_api_key(), 'Admin-managed key was not saved.');
    chatbot_test_assert(chatbot_get_api_key() === 'test-admin-key-not-real', 'Admin-managed key did not take precedence.');

    chatbot_save_api_key('');
    chatbot_test_assert(chatbot_get_api_key() === 'test-admin-key-not-real', 'Blank input unexpectedly replaced the saved key.');

    chatbot_clear_saved_api_key();
    chatbot_test_assert(!chatbot_has_saved_api_key(), 'Admin-managed key was not cleared.');
    chatbot_test_assert(chatbot_get_api_key() === 'test-env-key-not-real', 'Environment fallback was not restored after clearing.');

    echo "Chatbot secret storage tests passed.\n";
} finally {
    if (file_exists($secretFile)) {
        unlink($secretFile);
    }

    if ($previousSecretFile === false) {
        putenv('CHATBOT_SECRET_FILE');
    } else {
        putenv('CHATBOT_SECRET_FILE=' . $previousSecretFile);
    }

    if ($previousApiKey === false) {
        putenv('GEMINI_API_KEY');
    } else {
        putenv('GEMINI_API_KEY=' . $previousApiKey);
    }
}
