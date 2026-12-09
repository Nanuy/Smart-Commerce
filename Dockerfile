# ============================================================
# Stage 1: Build Vite/Tailwind assets (Node.js)
# ============================================================
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm ci --ignore-scripts

COPY . .
RUN npm run build

# ============================================================
# Stage 2: Laravel + Apache (PHP 8.3)
# ============================================================
FROM php:8.3-apache

# --- Dependensi sistem & ekstensi PHP ---
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libssl-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# --- Aktifkan mod_rewrite Apache ---
RUN a2enmod rewrite

# --- Arahkan DocumentRoot ke /public Laravel ---
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# --- Instal Composer ---
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# --- Salin file project ---
WORKDIR /var/www/html
COPY . .

# --- Salin hasil build Vite dari stage 1 ---
COPY --from=frontend /app/public/build ./public/build

# --- Instal dependensi PHP (production only) ---
RUN composer install --no-dev --optimize-autoloader --no-interaction

# --- Hak akses storage & cache ---
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# --- Entrypoint script ---
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Render.com menyuntikkan $PORT secara dinamis saat runtime
EXPOSE 10000

CMD ["/usr/local/bin/docker-entrypoint.sh"]
