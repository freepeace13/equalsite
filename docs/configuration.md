# Configuration

Settings live in `.env` at the repository root. Self-hosted installs start from
`.env.production.example` (through `scripts/setup-env.sh`); development starts from
`.env.example`. After a change, run `docker compose -f compose.prod.yaml up -d`.

## Site

| Variable | Default | Purpose |
|----------|---------|---------|
| `APP_NAME` | `Equalsite` | Name shown in page titles and emails. |
| `APP_DOMAIN` | `localhost` | Domain the instance is served on. |
| `APP_URL` | `https://${APP_DOMAIN}` | Full public URL, used in links and emails. |
| `SITE_ADDRESS` | `APP_DOMAIN` | What Caddy listens for. `:80` when another proxy handles TLS. |
| `HTTP_PORT` / `HTTPS_PORT` | `80` / `443` | Ports published on the host. |
| `REGISTRATION_ENABLED` | `true` | Set to `false` to stop new sign-ups. |
| `APP_SOURCE_URL` | upstream repository | Source link in the footer and sidebar. Change it if you run a modified version. |
| `EQUALSITE_VERSION` | `latest` | Tag of the images to build or run. |

## Secrets

`scripts/setup-env.sh` generates all of these.

| Variable | Purpose |
|----------|---------|
| `APP_KEY` | Encrypts sessions and two-factor secrets. Changing it logs everyone out and breaks two-factor logins. |
| `DB_PASSWORD` | MySQL password. Set when the database is first created; changing it here later does not change it in MySQL. |
| `CRAWLER_SECRET` | Shared token between Laravel and the crawler API. |
| `PUSHER_APP_KEY` / `PUSHER_APP_SECRET` | Soketi credentials. The key is sent to browsers; the secret is not. |

## Scanning

| Variable | Default | Purpose |
|----------|---------|---------|
| `SPIDER_PAGE_CAP` | `30` | Pages crawled per audit. The crawler never goes above 200. |
| `SPIDER_RESCAN_FREQUENCY_MINUTES` | `60` | Wait before the same account can audit the same domain again. `0` disables it. |

Each account can also run one audit per domain at a time and submit five audits a
minute. The crawler does not read `robots.txt`: only scan sites you are allowed to.

## Email

| Variable | Default | Purpose |
|----------|---------|---------|
| `MAIL_MAILER` | `log` | `smtp` to send email. `log` only writes it to the log. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | – | SMTP server. |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `hello@example.com` | Sender. |
| `SUPPORT_EMAIL` | `MAIL_FROM_ADDRESS` | Receives contact form messages. Shown on public pages and in `security.txt`. |

## Artifact storage

| Variable | Default | Purpose |
|----------|---------|---------|
| `AUDIT_ARTIFACTS_DRIVER` | `local` | `local` for a Docker volume, `s3` for an S3-compatible bucket. |
| `AUDIT_ARTIFACTS_BUCKET`, `_REGION`, `_ENDPOINT`, `_KEY`, `_SECRET` | – | Bucket settings for `s3`. |
| `AUDIT_ARTIFACTS_USE_PATH_STYLE` | `true` | Path-style URLs, which most non-AWS providers need. |

## Live updates

Browsers open a WebSocket on the site's own domain, and Caddy passes it to Soketi.
Set these only if you serve Soketi elsewhere:

| Variable | Purpose |
|----------|---------|
| `PUSHER_CLIENT_HOST` | Hostname browsers connect to. |
| `PUSHER_CLIENT_PORT` | Port. Defaults to 443 or 80, depending on the scheme. |
| `PUSHER_CLIENT_SCHEME` | `https` or `http`. |

`PUSHER_HOST`, `PUSHER_PORT` and `PUSHER_SCHEME` are how Laravel reaches Soketi
inside the Docker network.

## Error reporting

Off unless you set `SENTRY_LARAVEL_DSN` (web app) or `SENTRY_DSN` (crawler).
