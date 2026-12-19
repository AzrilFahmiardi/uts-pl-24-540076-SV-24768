# Image dikunci dengan digest: tag bisa dipindah penerbitnya, digest tidak.
# Varian alpine (kecil, tanpa paket yang tidak dipakai).
FROM dunglas/frankenphp:1.14.2-php8.3-alpine@sha256:d30cba75fe7e66b0e8b69c7b3b73b72d97d109f89a3bd4ba9ddcedac9a54e487

# Digest membekukan image, sedangkan tambalan keamanan Alpine terus terbit. Karena itu paket OS
# dinaikkan ke versi terbaru; celah yang belum ada tambalannya tidak bisa diperbaiki dari sini.
RUN apk upgrade --no-cache

RUN install-php-extensions pdo_mysql pcntl opcache zip

COPY --from=composer:2.8@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c /usr/bin/composer /usr/bin/composer

# Pengguna non-root. Caddy (di dalam FrankenPHP) perlu menulis ke /config dan /data.
RUN addgroup -g 10001 -S app \
    && adduser -S -u 10001 -G app -h /home/app app \
    && mkdir -p /config/caddy /data/caddy \
    && chown -R app:app /config /data

WORKDIR /app

# Dependensi dipasang lebih dulu supaya layer ini ter-cache selama composer.json / composer.lock tidak berubah.
# Dipasang sebagai root sehingga kode dan vendor tidak bisa diubah oleh proses aplikasi.
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .

# Hanya dua folder ini yang boleh ditulis aplikasi (log, cache, view, config:cache, route:cache).
# Memakai COPY --chown, bukan menghapus USER, supaya aplikasi tetap bisa menulis.
COPY --chown=app:app storage ./storage
COPY --chown=app:app bootstrap/cache ./bootstrap/cache
RUN install -d -o app -g app -m 0775 \
        storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Dijalankan setelah salinan di atas: package:discover menulis ulang bootstrap/cache/packages.php
# tanpa paket dev, menggantikan cache lama yang ikut terbawa dari komputer pengembang.
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R app:app bootstrap/cache

COPY Caddyfile /etc/caddy/Caddyfile
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod 0755 /usr/local/bin/docker-entrypoint.sh

ENV XDG_CONFIG_HOME=/config XDG_DATA_HOME=/data
USER app

EXPOSE 8000

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
