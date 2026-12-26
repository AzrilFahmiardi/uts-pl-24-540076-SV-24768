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
FROM nginxinc/nginx-unprivileged:1.30.6-alpine@sha256:f5116ed4606f3eb015dd4a8e28cb9b351476dc0ad4bc6e9f93b19cec130cdf03
# Alasan sama dengan backend: digest membekukan paket OS, jadi tambalan dinaikkan di sini (butuh root sesaat).
# Image ini mengunci nginx=1.30.6-r1 beserta modulnya di /etc/apk/world, sehingga apk upgrade saja tidak
# menaikkan nginx. Modul yang tidak dipakai dicopot (permukaan serang lebih kecil), lalu nginx dinaikkan.
USER root
RUN apk del --no-cache nginx-module-geoip nginx-module-image-filter nginx-module-njs nginx-module-xslt \
    && apk add --no-cache --upgrade 'nginx>=1.30.7-r0' \
    && apk upgrade --no-cache
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY security-headers.conf /etc/nginx/security-headers.conf
COPY --from=build --chown=nginx:nginx /home/node/app/dist /usr/share/nginx/html
USER nginx
EXPOSE 8080
