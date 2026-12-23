#!/bin/sh
# Starts the Bijak demo inside a GitHub Codespace. The first start builds the image and takes a few minutes.
set -eu

if [ -n "${CODESPACE_NAME:-}" ]; then
    APP_URL="https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
else
    APP_URL="http://localhost:8080"
fi
export APP_URL APP_DEMO=true TRUSTED_PROXIES='*'

docker compose up -d --build

echo "Waiting for Bijak to start..."
tries=0
until curl -fs http://localhost:8080/up >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -gt 90 ]; then
        echo "Bijak did not start. See: docker compose logs app"
        exit 1
    fi
    sleep 2
done
echo "Bijak demo is running at ${APP_URL}"
echo "Log in with demo@bijak.test and password bijak-demo"
