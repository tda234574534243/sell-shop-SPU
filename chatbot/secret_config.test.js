const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const test = require('node:test');
const { getGeminiApiKey } = require('./secret_config');

function withEnvironment(values, callback) {
  const previous = {};
  for (const name of Object.keys(values)) {
    previous[name] = process.env[name];
    if (values[name] === undefined) {
      delete process.env[name];
    } else {
      process.env[name] = values[name];
    }
  }

  try {
    callback();
  } finally {
    for (const name of Object.keys(values)) {
      if (previous[name] === undefined) {
        delete process.env[name];
      } else {
        process.env[name] = previous[name];
      }
    }
  }
}

function createSecretFile(t) {
  const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'chatbot-secret-test-'));
  t.after(() => fs.rmSync(directory, { recursive: true, force: true }));
  return path.join(directory, 'secret.json');
}

test('uses the admin-managed key before the environment fallback', t => {
  const secretFile = createSecretFile(t);
  fs.writeFileSync(secretFile, JSON.stringify({ gemini_api_key: 'test-admin-key-not-real' }));

  withEnvironment({
    CHATBOT_SECRET_FILE: secretFile,
    GEMINI_API_KEY: 'test-env-key-not-real'
  }, () => {
    assert.equal(getGeminiApiKey(), 'test-admin-key-not-real');
  });
});

test('falls back to the environment key when no secret file exists', t => {
  const secretFile = createSecretFile(t);

  withEnvironment({
    CHATBOT_SECRET_FILE: secretFile,
    GEMINI_API_KEY: 'test-env-key-not-real'
  }, () => {
    assert.equal(getGeminiApiKey(), 'test-env-key-not-real');
  });
});

test('rejects relative secret paths and does not expose malformed file contents', t => {
  const secretFile = createSecretFile(t);
  fs.writeFileSync(secretFile, 'test-secret-content-not-real');

  withEnvironment({
    CHATBOT_SECRET_FILE: 'relative-secret.json',
    GEMINI_API_KEY: ''
  }, () => {
    assert.throws(getGeminiApiKey, /absolute path/);
  });

  withEnvironment({
    CHATBOT_SECRET_FILE: secretFile,
    GEMINI_API_KEY: ''
  }, () => {
    assert.throws(getGeminiApiKey, error => {
      assert.equal(error.message, 'Unable to read chatbot secret configuration.');
      assert.equal(error.message.includes('test-secret-content-not-real'), false);
      return true;
    });
  });
});
