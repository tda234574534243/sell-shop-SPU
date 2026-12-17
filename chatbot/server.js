// Simple Express server that proxies chat requests to Google Gemini via @google/genai
const express = require('express');
const cors = require('cors');
const axios = require('axios');
const dotenv = require('dotenv');
const { GoogleGenAI } = require('@google/genai');
const { getGeminiApiKey } = require('./secret_config');
const { getGeminiModelName } = require('./model_config');

dotenv.config();

const PORT = process.env.PORT || 3000;
const HOST = process.env.HOST || '0.0.0.0';
const PRODUCTS_API = process.env.PRODUCTS_API_URL || 'http://localhost/sell-shop-SPU/chatbot/get_products.php';

const app = express();
app.use(cors());
app.use(express.json());

app.get('/', (req, res) => res.json({ status: 'ok' }));

// List available models (useful when a configured model isn't supported)
// Provide a REST-based fallback to list models using the public Generative Language API.
// This attempts to call the provider's models list endpoint with an API key.
app.get('/api/list-models', async (req, res) => {
  let apiKey;
  try {
    apiKey = getGeminiApiKey();
  } catch (error) {
    console.error('Unable to read chatbot secret configuration.');
    return res.status(500).json({ error: 'secret_config_unavailable', message: 'Chatbot secret configuration is unavailable.' });
  }

  if (!apiKey) {
    return res.status(400).json({ error: 'api_key_missing', message: 'Configure a Gemini API key in admin settings or the Node.js environment.' });
  }

  try {
    // Try v1 endpoint first, then v1beta
    const endpoints = [
      {
        name: 'v1',
        url: `https://generativelanguage.googleapis.com/v1/models?key=${encodeURIComponent(apiKey)}`
      },
      {
        name: 'v1beta',
        url: `https://generativelanguage.googleapis.com/v1beta/models?key=${encodeURIComponent(apiKey)}`
      }
    ];
    for (const endpoint of endpoints) {
      try {
        const r = await axios.get(endpoint.url, { timeout: 5000 });
        if (r && r.data) return res.json(r.data);
      } catch (e) {
        console.warn('model-list attempt failed for', endpoint.name, (e && e.response && e.response.status) || 'request failed');
      }
    }
    return res.status(502).json({ error: 'could_not_list_models', message: 'All remote model-list endpoints failed. Check API key and network.' });
  } catch (e) {
    console.error('list-models fallback failed.');
    return res.status(500).json({ error: 'internal_error', message: 'Unable to list models.' });
  }
});

app.post('/api/chat', async (req, res) => {
  try {
    const { message } = req.body;
    if (!message || message.trim().length === 0) return res.status(400).json({ error: 'message required' });

    let apiKey;
    try {
      apiKey = getGeminiApiKey();
    } catch (error) {
      console.error('Unable to read chatbot secret configuration.');
      return res.status(500).json({ error: 'secret_config_unavailable', message: 'Chatbot secret configuration is unavailable.' });
    }
    if (!apiKey) {
      return res.status(503).json({ error: 'api_key_missing', message: 'Configure a Gemini API key in admin settings or the Node.js environment.' });
    }

    // fetch product list from PHP endpoint
    let products = [];
    try {
      const r = await axios.get(PRODUCTS_API);
      products = Array.isArray(r.data) ? r.data : [];
    } catch (e) {
      console.warn('Could not fetch products list:', e.message);
    }

    // Build context with product name, code, price, manufacturer, stock and warranty (limit length)
    const examples = products.slice(0, 50).map(p => {
      const gia = p.Gia || (p.GiaTien || p.GiaTien === 0 ? `${Number(p.GiaTien).toLocaleString('vi-VN')}₫` : 'N/A');
      const nsx = p.NSX || 'N/A';
      const soluong = (p.SoLuong !== undefined && p.SoLuong !== null) ? p.SoLuong : 'N/A';
      const baohanh = p.BaoHanh || 'N/A';
      return `- ${p.TenSP} (MaSP: ${p.MaSP || 'N/A'}, Gia: ${gia}, NSX: ${nsx}, SoLuong: ${soluong}, BaoHanh: ${baohanh}): ${p.MoTa || ''}`;
    }).join('\n');

    const system = `You are a helpful product recommendation assistant. Use the provided product list to recommend suitable items based on the user's request. If available, include price, stock (SoLuong), manufacturer (NSX), and warranty (BaoHanh) in your reply when relevant. Reply concisely and include product names and reasons.`;
    const prompt = `SYSTEM:\n${system}\n\nPRODUCTS:\n${examples}\n\nUSER:\n${message}\n\nRESPONSE:`;

    const modelName = getGeminiModelName();

    try {
      const ai = new GoogleGenAI({ apiKey });
      const response = await ai.models.generateContent({ model: modelName, contents: prompt });
      const text = (response && response.text) || '';

      return res.json({ reply: text });
    } catch (genErr) {
      console.error('generateContent failed.');
      // Some SDKs return a descriptive message when the model is not found.
      if ((genErr && genErr.code === 404) || /not found/i.test(String((genErr && genErr.message) || genErr))) {
        return res.status(400).json({
          error: 'model_not_found',
          message: `Gemini model "${modelName}" was not found. Set GEMINI_MODEL to a model available to your API key.`
        });
      }
      return res.status(500).json({ error: 'generate_failed', message: 'Unable to generate a reply.' });
    }
  } catch (err) {
    console.error('Chat request failed.');
    res.status(500).json({ error: 'internal_error' });
  }
});

function startServer() {
  const server = app.listen(PORT, HOST, () => {
    console.log(`Chatbot server listening on ${HOST}:${PORT}`);
  });
  return server;
}

if (require.main === module) {
  startServer();
}

module.exports = { app, startServer };
