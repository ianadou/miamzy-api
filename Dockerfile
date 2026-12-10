FROM dunglas/frankenphp:1.14-php8.5

RUN install-php-extensions @composer pdo_pgsql redis zip

ARG UID=1000
ARG GID=1000

RUN groupadd --non-unique --gid ${GID} app \
    && useradd --uid ${UID} --gid ${GID} --create-home app \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R app:app /config/caddy /data/caddy

ENV SERVER_NAME=:8080

USER app
