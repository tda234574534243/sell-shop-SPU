const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { after, before, test } = require('node:test');

const temporaryDirectory = fs.mkdtempSync(path.join(os.tmpdir(), 'chatbot-api-test-'));
const previousSecretPath = process.env.CHATBOT_SECRET_FILE;
const previousApiKey = process.env.GEMINI_API_KEY;
process.env.CHATBOT_SECRET_FILE = path.join(temporaryDirectory, 'missing-secret.json');
process.env.GEMINI_API_KEY = '';

const { app } = require('./server');
let server;
let baseUrl;

before(async () => {
  server = app.listen(0, '127.0.0.1');
  await new Promise((resolve, reject) => {
    server.once('listening', resolve);
    server.once('error', reject);
  });
  baseUrl = `http://127.0.0.1:${server.address().port}`;
});

after(async () => {
  if (server) {
    await new Promise((resolve, reject) => {
      server.close(error => (error ? reject(error) : resolve()));
    });
  }
  fs.rmSync(temporaryDirectory, { recursive: true, force: true });

  if (previousSecretPath === undefined) {
    delete process.env.CHATBOT_SECRET_FILE;
  } else {
    process.env.CHATBOT_SECRET_FILE = previousSecretPath;
  }
  if (previousApiKey === undefined) {
    delete process.env.GEMINI_API_KEY;
  } else {
    process.env.GEMINI_API_KEY = previousApiKey;
  }
});

test('health endpoint responds without contacting external services', async () => {
  const response = await fetch(`${baseUrl}/`);
  assert.equal(response.status, 200);
  assert.deepEqual(await response.json(), { status: 'ok' });
});

test('chat endpoint rejects empty messages', async () => {
  const response = await fetch(`${baseUrl}/api/chat`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ message: '   ' })
  });
  assert.equal(response.status, 400);
  assert.deepEqual(await response.json(), { error: 'message required' });
});

test('chat endpoint reports missing API key without calling Gemini', async () => {
  const response = await fetch(`${baseUrl}/api/chat`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ message: 'recommend a laptop' })
  });
  assert.equal(response.status, 503);
  assert.equal((await response.json()).error, 'api_key_missing');
});

test('history endpoint reports unavailable storage', async () => {
  const response = await fetch(`${baseUrl}/api/history?session_id=test-session`);
  assert.equal(response.status, 503);
  assert.deepEqual(await response.json(), { error: 'mongo_unavailable' });
});
