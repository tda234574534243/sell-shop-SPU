const assert = require('node:assert/strict');
const test = require('node:test');
const { getGeminiModelName } = require('./model_config');

test('uses Gemini Flash-Lite by default for low-latency replies', () => {
  const previousModel = process.env.GEMINI_MODEL;
  delete process.env.GEMINI_MODEL;
  try {
    assert.equal(getGeminiModelName(), 'gemini-3.5-flash-lite');
  } finally {
    if (previousModel === undefined) {
      delete process.env.GEMINI_MODEL;
    } else {
      process.env.GEMINI_MODEL = previousModel;
    }
  }
});

test('honors an explicit GEMINI_MODEL override', () => {
  const previousModel = process.env.GEMINI_MODEL;
  process.env.GEMINI_MODEL = 'gemini-test-model';
  try {
    assert.equal(getGeminiModelName(), 'gemini-test-model');
  } finally {
    if (previousModel === undefined) {
      delete process.env.GEMINI_MODEL;
    } else {
      process.env.GEMINI_MODEL = previousModel;
    }
  }
});
