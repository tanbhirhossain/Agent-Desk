#!/usr/bin/env sh
set -eu

case "$(uname -s)" in
    MINGW*|MSYS*|CYGWIN*)
        echo 'The AgentDesk Windows VPS uses scripts/boot.ps1; this helper will not run Docker or Compose on Windows.' >&2
        exit 1
        ;;
esac
cd "$(dirname "$0")/.."

command -v docker >/dev/null 2>&1 || { echo 'Docker CLI is required; no services were changed.' >&2; exit 1; }
docker compose version >/dev/null 2>&1 || { echo 'Docker Compose is required; no services were changed.' >&2; exit 1; }

if [ ! -f .env ]; then cp .env.example .env; fi

docker compose build app
docker compose run --rm --no-deps app composer install --no-interaction --prefer-dist
grep -Eq '^APP_KEY=base64:.+' .env || docker compose run --rm --no-deps app php artisan key:generate --force
docker compose --profile build run --rm node
docker compose up -d --build
docker compose exec -T app php artisan migrate --force

echo 'AgentDesk development stack is up. Check http://localhost:8080/healthz.'
