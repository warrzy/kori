# Image de recette KORI (VPS). Contient les dépendances de développement pour
# pouvoir exécuter Pest/PHPStan sur le serveur (environnement de recette, pas de production).

# Bases via miroir ECR public (évite rate-limit / Cloudflare Docker Hub en CI Recette).
# --- Dépendances PHP
FROM public.ecr.aws/docker/library/composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-req=ext-*
COPY . .
RUN composer dump-autoload --optimize --no-scripts

# --- Assets frontend (Ziggy lit les routes via le paquet PHP : vendor requis)
FROM public.ecr.aws/docker/library/node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app /app
RUN npm run build

# --- Serveur web (assets de la même release)
FROM public.ecr.aws/docker/library/nginx:1.27-alpine AS web
COPY docker/staging/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=assets /app/public /var/www/kori/public

# --- Application (PHP-FPM)
FROM public.ecr.aws/docker/library/php:8.3-fpm-bookworm AS app
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev unzip postgresql-client \
    && docker-php-ext-install pdo_pgsql intl zip bcmath opcache pcntl \
    && pecl install redis && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
COPY docker/staging/php.ini /usr/local/etc/php/conf.d/kori.ini
WORKDIR /var/www/kori
COPY --from=assets --chown=www-data:www-data /app /var/www/kori
# .env vide : la configuration vient des variables d'environnement (env_file) ; évite l'avertissement dotenv.
RUN rm -rf node_modules && touch .env && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm"]
