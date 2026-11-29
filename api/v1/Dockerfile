# API image: serves /track/api/v1/ and runs the predict engine.
# Built and pushed to ACR by .github/workflows/cd.yml.
FROM php:8.6-apache

# Production PHP settings (errors to the log, not to visitors).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# TODO(#2): build the AMSAT predict (ptw) from source in a build stage and
# install it as /usr/local/bin/predict-ptw. Until that source is in the
# repo this image has no engine: health.php reports "down" and passes.php
# returns no passes. predict also wants a ~/.predict directory for the web
# user, or it starts its first-run setup.
RUN mkdir -p /var/www/.predict && chown www-data:www-data /var/www/.predict

COPY docker/apache.conf /etc/apache2/conf-enabled/satellite-pass-predictions.conf
COPY . /var/www/html/track/api/v1/
# Old URL /track/api/ served the v1 usage text.
RUN ln -s v1/index.php /var/www/html/track/api/index.php

ENV SATELLITES_FILE=/var/www/html/track/api/v1/data/satellites.json \
    PREDICT_BIN=/usr/local/bin/predict-ptw \
    PREDICT_TLE=/data/predict.tle

HEALTHCHECK --interval=60s --timeout=5s --start-period=10s \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/track/api/v1/health.php") === false ? 1 : 0);'
