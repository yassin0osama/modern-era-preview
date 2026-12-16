FROM php:8.4-cli-alpine

WORKDIR /app

# Runtime code only. Old Node files can remain in the GitHub repo without affecting this image.
COPY index.php router.php .user.ini ./
COPY config ./config
COPY css ./css
COPY js ./js
COPY lib ./lib
COPY bin ./bin
COPY views ./views
COPY assets /seed/assets
COPY data /seed/data
COPY uploads /seed/uploads
COPY docker-entrypoint.sh ./docker-entrypoint.sh

RUN chmod +x /app/docker-entrypoint.sh \
    && mkdir -p /app/data /app/uploads /app/assets

EXPOSE 10000

CMD ["/app/docker-entrypoint.sh"]
