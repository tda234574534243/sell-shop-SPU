function getGeminiModelName() {
  const configuredModel = (process.env.GEMINI_MODEL || '').trim();
  return configuredModel || 'gemini-3.8-flash';
}

module.exports = { getGeminiModelName };
