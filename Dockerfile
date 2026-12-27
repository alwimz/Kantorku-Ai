FROM php:8.4-cli-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip zip curl ca-certificates sqlite3 libsqlite3-dev \
    libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    ffmpeg chromium python3 python3-venv python3-pip \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_sqlite gd zip pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV CHROME_PATH=/usr/bin/chromium
WORKDIR /var/www/kantor-ai
EXPOSE 8000
CMD ["bash", "scripts/serve-web.sh"]
