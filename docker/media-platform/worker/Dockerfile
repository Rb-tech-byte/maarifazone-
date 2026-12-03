FROM node:20-alpine

RUN apk add --no-cache ffmpeg curl ca-certificates

WORKDIR /app

COPY package.json ./
RUN npm install --omit=dev --no-audit --no-fund

COPY bootstrap-buckets.mjs server.mjs ./

EXPOSE 9005

HEALTHCHECK --interval=20s --timeout=5s --start-period=10s --retries=3 \
  CMD curl -fsS http://127.0.0.1:9005/health || exit 1

CMD ["node", "server.mjs"]

