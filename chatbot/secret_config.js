const fs = require('fs');
const os = require('os');
const path = require('path');

function getGeminiApiKey() {
  const configuredSecretFile = (process.env.CHATBOT_SECRET_FILE || '').trim();
  if (configuredSecretFile && !path.isAbsolute(configuredSecretFile)) {
    throw new Error('CHATBOT_SECRET_FILE must be an absolute path.');
  }

  const secretFile = configuredSecretFile || path.join(os.tmpdir(), 'sell-shop-spu-chatbot-secret.json');
  const environmentApiKey = (process.env.GEMINI_API_KEY || '').trim();

  try {
    const secrets = JSON.parse(fs.readFileSync(secretFile, 'utf8'));
    const savedApiKey = secrets && typeof secrets.gemini_api_key === 'string'
      ? secrets.gemini_api_key.trim()
      : '';
    return savedApiKey || environmentApiKey;
  } catch (error) {
    if (error && error.code === 'ENOENT') {
      return environmentApiKey;
    }

    throw new Error('Unable to read chatbot secret configuration.');
  }
}

module.exports = { getGeminiApiKey };
