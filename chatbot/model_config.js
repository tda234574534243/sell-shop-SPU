function getGeminiModelName() {
  const configuredModel = (process.env.GEMINI_MODEL || '').trim();
  return configuredModel || 'gemini-3.5-flash-lite';
}

module.exports = { getGeminiModelName };
