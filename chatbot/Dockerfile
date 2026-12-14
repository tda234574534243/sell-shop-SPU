FROM node:22-alpine

WORKDIR /app
COPY package*.json ./
RUN npm ci --omit=dev
COPY --chown=33:33 . .

ENV HOST=0.0.0.0
ENV PORT=3000
USER 33:33

CMD ["node", "server.js"]
