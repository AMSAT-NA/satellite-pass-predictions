# API image: serves /api/v1/, runs the predict engine, and keeps the
# satellite list and elements current from the AMSAT GP feed.
# Built and pushed to ACR by .github/workflows/cd.yml.
FROM php:8.6-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl \
    && rm -rf /var/lib/apt/lists/*

# Production PHP settings (errors to the log, not to visitors).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# TODO(#2): build the AMSAT predict (ptw) from source in a build stage and
# install it as /usr/local/bin/predict-ptw. Until that source is in the
# repo this image has no engine: health.php reports "down" and passes.php
# returns no passes. predict also wants a ~/.predict directory for the web
# user, or it starts its first-run setup.
RUN mkdir -p /var/www/.predict /data \
    && chown www-data:www-data /var/www/.predict /data

COPY docker/apache.conf /etc/apache2/conf-enabled/satellite-pass-predictions.conf

# The web root gets api/v1/ minus its image-only files (docker/: the sync
# job, its crontab, the entrypoint).
COPY . /var/www/html/api/v1/
RUN rm -rf /var/www/html/api/v1/Dockerfile /var/www/html/api/v1/.dockerignore /var/www/html/api/v1/docker \
    && ln -s v1/index.php /var/www/html/api/index.php

# supercronic runs the feed sync on a schedule. Pinned by version and
# checksum, as in satellite-status.
ENV SUPERCRONIC_URL=https://github.com/aptible/supercronic/releases/download/v0.2.44/supercronic-linux-amd64 \
    SUPERCRONIC_SHA1SUM=6eb0a8e1e6673675dc67668c1a9b6409f79c37bc \
    SUPERCRONIC=supercronic-linux-amd64
RUN curl -fsSLO "$SUPERCRONIC_URL" \
    && echo "${SUPERCRONIC_SHA1SUM}  ${SUPERCRONIC}" | sha1sum -c - \
    && chmod +x "$SUPERCRONIC" \
    && mv "$SUPERCRONIC" "/usr/local/bin/${SUPERCRONIC}" \
    && ln -s "/usr/local/bin/${SUPERCRONIC}" /usr/local/bin/supercronic

# Command-line job outside the web root.
COPY docker/bin/ /opt/satellite-pass-predictions/bin/
COPY docker/crontab /etc/satellite-pass-predictions/crontab
COPY docker/docker-entrypoint.sh /usr/local/bin/satellite-pass-predictions-entrypoint
RUN chmod +x /usr/local/bin/satellite-pass-predictions-entrypoint

ENV PREDICT_BIN=/usr/local/bin/predict-ptw \
    PREDICT_TLE=/data/predict.tle \
    SATELLITES_FILE=/data/satellites.json

HEALTHCHECK --interval=60s --timeout=5s --start-period=60s \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/api/v1/health.php") === false ? 1 : 0);'

ENTRYPOINT ["satellite-pass-predictions-entrypoint"]
CMD ["apache2-foreground"]
