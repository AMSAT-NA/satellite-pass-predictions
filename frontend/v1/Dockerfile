# Frontend image: serves / (pass predictions and the tracking map).
# Reads all data from the API at API_INTERNAL_URL; no predict here.
# Built and pushed to ACR by .github/workflows/cd.yml.
FROM php:8.6-apache@sha256:17e914da4f48db2a395f3a9e69206cd311b2d8dfdebc802477a31a69a246ecff

# Production PHP settings: errors to the log, and output buffering so the
# saved-location cookie can be set after the page starts.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# mbstring: Parsedown (banner rendering) needs it, and the PHP 8.6 images
# no longer include it (same fix as satellite-status).
RUN php -m | grep -qx mbstring || { docker-php-ext-configure mbstring --disable-mbregex && docker-php-ext-install mbstring; }

COPY docker/apache.conf /etc/apache2/conf-enabled/satellite-pass-predictions.conf
COPY . /var/www/html/
RUN rm -rf /var/www/html/Dockerfile /var/www/html/.dockerignore /var/www/html/docker /var/www/html/index.html \
    && mkdir -p /var/www/html/content

HEALTHCHECK --interval=60s --timeout=5s --start-period=10s \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/assets/style.css") === false ? 1 : 0);'
