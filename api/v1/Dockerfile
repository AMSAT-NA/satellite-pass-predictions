# API image: serves /api/v1/, runs the predict engine (built below from
# api/v1/predict/), and keeps the satellite list and elements current from
# the AMSAT GP feed.
# Built and pushed to ACR by .github/workflows/cd.yml.
# ── predict engine ───────────────────────────────────────────────────────
# Stock KD2BD PREDICT 2.3.1 plus AMSAT's patches (predict/), compiled on
# the same base image so the libraries match at run time.
FROM php:8.6-apache@sha256:17e914da4f48db2a395f3a9e69206cd311b2d8dfdebc802477a31a69a246ecff AS predict
RUN apt-get update \
    && apt-get install -y --no-install-recommends gcc libc6-dev libncurses-dev libasound2-dev patch \
    && rm -rf /var/lib/apt/lists/*
COPY predict/ /src/predict/
RUN /src/predict/build.sh /usr/local/bin/predict-ptw

# ── API ─────────────────────────────────────────────────────────────────
FROM php:8.6-apache@sha256:17e914da4f48db2a395f3a9e69206cd311b2d8dfdebc802477a31a69a246ecff

# curl for supercronic's download; ncurses and ALSA are predict's
# run-time libraries.
RUN apt-get update \
    && apt-get install -y --no-install-recommends curl libncurses6 libasound2t64 \
    && rm -rf /var/lib/apt/lists/*
COPY --from=predict /usr/local/bin/predict-ptw /usr/local/bin/predict-ptw
# The engine is GPL-2.0-or-later (the rest of the app is MIT): ship its
# license and point to its source.
COPY predict/COPYING predict/README.md /usr/local/share/doc/predict/
COPY predict/predict-2.3.1.tar.gz /tmp/predict.tgz
# predict's stock data files (transponder database etc.), at the path its
# build points to. With -t and -q on the command line it needs no ~/.predict.
RUN mkdir -p /usr/local/share/predict \
    && tar -xzf /tmp/predict.tgz -C /usr/local/share/predict --strip-components=1 predict-2.3.1/default \
    && rm /tmp/predict.tgz

# Production PHP settings (errors to the log, not to visitors).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

RUN mkdir -p /data && chown www-data:www-data /data

COPY docker/apache.conf /etc/apache2/conf-enabled/satellite-pass-predictions.conf

# The web root gets api/v1/ minus its image-only files (docker/: the sync
# job, its crontab, the entrypoint; predict/: the engine source) and the
# OpenAPI source (openapi_spec.php; openapi.json is what's served).
COPY . /var/www/html/api/v1/
RUN rm -rf /var/www/html/api/v1/Dockerfile /var/www/html/api/v1/.dockerignore /var/www/html/api/v1/docker /var/www/html/api/v1/predict /var/www/html/api/v1/openapi_spec.php \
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
