#!/usr/bin/env bash
#
# Creates .env for compose.prod.yaml with freshly generated secrets.
#
#   ./scripts/setup-env.sh audits.example.com
#
# Refuses to touch an existing .env: replacing its secrets would lock you out of
# the database and invalidate encrypted data.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ -e .env ]; then
    echo ".env already exists, leaving it alone. Move it away first to start over." >&2
    exit 1
fi

if ! command -v openssl >/dev/null; then
    echo "openssl is required to generate secrets." >&2
    exit 1
fi

domain="${1:-}"
if [ -z "$domain" ]; then
    read -rp "Domain for this instance [localhost]: " domain
    domain="${domain:-localhost}"
fi

if ! [[ "$domain" =~ ^[A-Za-z0-9.-]+$ ]]; then
    echo "Pass a bare domain such as audits.example.com, without https:// or a path." >&2
    exit 1
fi

app_key="base64:$(openssl rand -base64 32)"
db_password="$(openssl rand -hex 24)"
crawler_secret="$(openssl rand -hex 32)"
pusher_key="$(openssl rand -hex 16)"
pusher_secret="$(openssl rand -hex 32)"

umask 077
sed \
    -e "s|^APP_DOMAIN=.*|APP_DOMAIN=${domain}|" \
    -e "s|^APP_KEY=.*|APP_KEY=${app_key}|" \
    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${db_password}|" \
    -e "s|^CRAWLER_SECRET=.*|CRAWLER_SECRET=${crawler_secret}|" \
    -e "s|^PUSHER_APP_KEY=.*|PUSHER_APP_KEY=${pusher_key}|" \
    -e "s|^PUSHER_APP_SECRET=.*|PUSHER_APP_SECRET=${pusher_secret}|" \
    .env.production.example > .env

cat <<EOF
Created .env for ${domain}.

Next:
  docker compose -f compose.prod.yaml build
  docker compose -f compose.prod.yaml up -d

Then open https://${domain} and create your account.
EOF
