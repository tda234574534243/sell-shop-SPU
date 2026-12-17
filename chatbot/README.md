# Chatbot (sell-shop-SPU)

Lightweight chatbot proxy that connects the frontend chat bubble to a generative model (Google Gemini / Generative Language API). Designed as a small service to keep API keys off the browser and to provide product context (product list) to the model.

## Goals
- Provide product-aware recommendations and short conversational help for shoppers.
- Keep the provider API key on the server (no exposure in client JS).
- Keep integration simple so it can be extended (history, structured replies, analytics).

## Architecture

- Client (browser): `template/chatBubble.php` — UI, sends user message to local Node proxy `/api/chat` and renders replies. UI improvements: avatars, typing indicator, basic rendering of lists and links.
- Node proxy: `chatbot/server.js` — Express server that:
  - receives POST `/api/chat` with `{ message }` JSON
  - fetches product context from `chatbot/get_products.php`
  - builds a prompt (system + product list + user message)
  - calls the configured generative model via the `@google/genai` SDK
  - returns `{ reply }` JSON to the client
- PHP endpoints: `chatbot/get_products.php` returns product summaries; `get_history.php` and `save_history.php` read and write signed-in users' chat history in the application's MySQL database.

PHP owns user sessions and history persistence; Node handles model calls and API secrets. MongoDB is not used.

## Files
- `server.js` — main Node proxy
- `../helper/chatbot_history.php` — MySQL connection and history table setup
- `get_history.php`, `save_history.php` — authenticated history API endpoints
- `.env` — environment variables (not committed; a template is included)
- `get_products.php` — product-list endpoint
- `template/chatBubble.php` — UI included into `template/footer.php`

## Theory / Prompting
- System prompt includes concise instructions: be a product recommendation assistant, use supplied product list, answer concisely and mention product names and reasons.
- Product context is limited (controlled by `MAX_PRODUCTS_CONTEXT`) to avoid exceeding token limits.
- Server is authoritative for model choice, temperature and other generation settings — do not trust client-provided settings.

## Dependencies
- Node (recommended v18+)
- npm packages (in `package.json`): `@google/genai`, `express`, `axios`, `cors`, `dotenv`

## Environment variables (.env)
- `GEMINI_API_KEY` — optional fallback API key for the provider
- `CHATBOT_SECRET_FILE` — optional absolute path to the server-only JSON file managed by the admin settings page; configure the same path for PHP and Node.js
- `GEMINI_MODEL` — model id to use (default: `gemini-3.5-flash-lite`, Google's stable low-latency model optimized for speed and cost; see [Choosing a model](https://ai.google.dev/gemini-api/docs/choosing-a-model))
- `PORT` — Node server port (default `3000`)
- `HOST` — bind address (default `0.0.0.0`; use `127.0.0.1` for local-only access)
- `PRODUCTS_API_URL` — full URL to `get_products.php`
- `CHATBOT_CHAT_API_URL` — optional default chat endpoint shown in the admin settings page
- `NODE_ENV` — `development` or `production`
- `MAX_PRODUCTS_CONTEXT` — max number of products to include in prompt (default 30)

There is a `.env` file in the folder with placeholders — set `GEMINI_MODEL` and, optionally, `GEMINI_API_KEY`.

At **Admin → Cài đặt chatbot**, an administrator can configure the chat API URL and enter, replace, or remove the Gemini API key. The key is stored in a JSON file outside the web root and is never returned to the browser. The Node service reads the file on each request, so key changes take effect without restarting Node. If no admin-managed key is saved, Node falls back to `GEMINI_API_KEY`.

The history endpoints require a signed-in website session. Chat exchanges are stored in the `chatbot_history` MySQL table and the table is created automatically when the history API is first used. The history tab lists separate sessions by latest activity and opens each session independently. Guest chats are not persisted.
Existing history stored in MongoDB is not migrated automatically.

By default, PHP and Node use a file named `sell-shop-spu-chatbot-secret.json` in their system temporary directory. For deployment, configure `CHATBOT_SECRET_FILE` to the same persistent absolute path outside the web root in both services, especially if their temporary directories differ or may be cleaned. On Unix, the key file is written with mode `0640`; use a restricted shared group for PHP and Node, and ensure the parent directory is not accessible to other users. On Windows, use ACLs to restrict access to the service accounts.

## Install & Run (development)

1. From the `chatbot/` folder:
```bash
npm install
```
2. Create or update `.env` with the model and optional fallback key. Example:
```text
GEMINI_API_KEY=YOUR_KEY_HERE
GEMINI_MODEL=gemini-3.5-flash-lite
PORT=3000
PRODUCTS_API_URL=http://localhost/sell-shop-SPU/chatbot/get_products.php
NODE_ENV=development
# Optional: limit prompt size or product count
MAX_PRODUCTS_CONTEXT=30
```
3. Start:
```bash
node server.js
```
4. Open your PHP site normally (e.g., http://localhost/sell-shop-SPU). The chat bubble is included in the footer.

## Quick tests
- List models (REST fallback): `curl http://localhost:3000/api/list-models`
- Send a test chat: `curl -X POST http://localhost:3000/api/chat -H "Content-Type: application/json" -d '{"message":"gợi ý áo thun nam"}'`

## Security & Operational Notes
- Do NOT commit `.env` or API keys to source control.
- Restrict CORS to your site in production (the current server allows all origins for dev convenience).
- Rate-limit requests, add authentication if exposing beyond localhost.
- Consider using a service account or server-side IAM credentials rather than API keys where supported.
- Monitor usage and cost on your model provider dashboard.

## Future improvements (suggestions)
- Add session/history per user (store in DB or Redis) to provide context-aware replies.
- Structure model output (JSON) so client can render product cards, prices, and direct links.
- Add streaming responses to the UI for faster perceived responses.
- Add server-side caching of product lists and prompt templates.
- Improve prompt engineering (few-shot examples, dynamic temperature per task).
- Add authentication for the `/api/chat` endpoint and rate limiting.

## Troubleshooting
- If `generateContent` returns model-not-found: call `/api/list-models` to see supported model ids, then set `GEMINI_MODEL` accordingly.
- If model calls fail with 401/403: check the key saved in **Admin → Cài đặt chatbot**, or the `GEMINI_API_KEY` fallback, and provider permissions.
- If responses are cut off: reduce product count or use a model with larger token limit.
