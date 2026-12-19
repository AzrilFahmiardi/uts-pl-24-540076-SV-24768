# Tahap 1: build aplikasi dengan Node.js (tahap ini tidak ikut ke image akhir)
FROM node:20.19-alpine@sha256:658d0f63e501824d6c23e06d4bb95c71e7d704537c9d9272f488ac03a370d448 AS build
USER node
WORKDIR /home/node/app

COPY --chown=node:node package.json package-lock.json ./
RUN npm ci

COPY --chown=node:node . .
ARG VITE_API_URL=/api
ENV VITE_API_URL=$VITE_API_URL
RUN npm run build

# Tahap 2: sajikan hasil build dengan Nginx varian unprivileged (berjalan sebagai uid 101,
# mendengarkan port 8080 sehingga tidak butuh hak root untuk port di bawah 1024).
FROM nginxinc/nginx-unprivileged:1.27-alpine@sha256:65e3e85dbaed8ba248841d9d58a899b6197106c23cb0ff1a132b7bfe0547e4c0
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build --chown=nginx:nginx /home/node/app/dist /usr/share/nginx/html
USER nginx
EXPOSE 8080
