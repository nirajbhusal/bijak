#!/usr/bin/env sh
# Installs Bijak with Docker on a Linux or macOS computer.
#   sh install.sh           your own business
#   sh install.sh --demo    a demo with sample data
# Safe to run again: it keeps the settings in bijak.env and only rebuilds and restarts.
set -eu

cd "$(dirname "$0")"
ENV_FILE=bijak.env

command -v docker >/dev/null 2>&1 || { echo "Docker is not installed. Get it from https://docs.docker.com/get-docker/ and run this again."; exit 1; }
docker compose version >/dev/null 2>&1 || { echo "This Docker has no 'docker compose'. Update Docker and run this again."; exit 1; }
docker info >/dev/null 2>&1 || { echo "Docker is installed but not running, or you may not use it. Start Docker (or use sudo) and run this again."; exit 1; }

if [ ! -f "$ENV_FILE" ]; then
    # The database password is fixed the first time the database is created, so it is made once and kept.
    password=$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 32)
    port=${BIJAK_PORT:-8080}
    {
        echo "BIJAK_PORT=$port"
        echo "APP_URL=${APP_URL:-http://localhost:$port}"
        echo "DB_PASSWORD=$password"
    } >"$ENV_FILE"
    chmod 600 "$ENV_FILE"
    echo "Wrote settings to $ENV_FILE. Keep this file: it holds the database password."
fi

demo=false
[ "${1:-}" = "--demo" ] && demo=true
port=$(sed -n 's/^BIJAK_PORT=//p' "$ENV_FILE")

echo "Building and starting Bijak. The first run downloads about 1 GB and can take several minutes."
APP_DEMO=$demo docker compose --env-file "$ENV_FILE" up -d --build

printf "Waiting for Bijak to answer"
tries=0
until curl -fsS -o /dev/null "http://localhost:$port/up" 2>/dev/null; do
    tries=$((tries + 1))
    if [ "$tries" -gt 90 ]; then
        echo
        echo "Bijak did not answer after 3 minutes. Look at the log with: docker compose --env-file $ENV_FILE logs app"
        exit 1
    fi
    printf "."
    sleep 2
done
echo
echo "Bijak is running at http://localhost:$port"
if [ "$demo" = true ]; then
    echo "Demo login: demo@bijak.test / bijak-demo"
else
    echo "Open it in your browser and fill in the setup screen."
fi
echo "To stop it: docker compose --env-file $ENV_FILE down    (your data is kept)"
