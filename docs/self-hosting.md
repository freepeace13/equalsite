# Self-hosting Equalsite

Equalsite runs as a Docker Compose stack on a single machine. This guide takes a
fresh server to a working instance, then covers upgrades and backups.

For every setting, see [configuration.md](configuration.md).

## Requirements

- A 64-bit Linux server. The memory limits in `compose.prod.yaml` add up to about
  7 GB, so plan for **4 vCPU and 8 GB RAM**. The crawler, which runs headless
  Chromium, takes the largest share.
- Docker Engine with Docker Compose **2.24 or newer** (`docker compose version`).
- `git` and `openssl`.
- A domain pointing at the server, with ports 80 and 443 reachable. Not needed to
  try it on your own machine.

[Install Docker Engine](https://docs.docker.com/engine/install/) from Docker's own
packages if you don't have it yet.

## Install

```bash
git clone https://github.com/freepeace13/equalsite.git
cd equalsite
./scripts/setup-env.sh audits.example.com
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml up -d
```

`setup-env.sh` writes `.env` with generated secrets. Keep a copy somewhere safe:
without `APP_KEY` and `DB_PASSWORD` a database backup is of little use.

The first build downloads Chromium and compiles the frontend, so it takes a while.
Database migrations run automatically when the `web` container starts, and Caddy
requests a TLS certificate for your domain.

Check that everything is up:

```bash
docker compose -f compose.prod.yaml ps
curl -I https://audits.example.com/up     # expect HTTP 200
```

Open the site, create your account and run an audit. The progress page should
update live, without reloading.

### Trying it on your own machine

Use `localhost` as the domain and open <https://localhost>. Caddy signs that
certificate itself, so your browser will show a warning.

## Lock it down

**Anyone who can sign up can make your server load URLs.** The crawler does not
block private addresses, so a scan can reach other machines on your network,
other containers in the stack, and your cloud provider's metadata service. That
is useful for auditing internal sites, and unsafe with strangers.

- After creating your account, set `REGISTRATION_ENABLED=false` in `.env` and run
  `docker compose -f compose.prod.yaml up -d`.
- If you leave sign-up open, restrict outbound traffic from the crawler containers
  at the firewall, at minimum to private ranges and `169.254.169.254`.

Only Caddy publishes ports. MySQL, Redis, Soketi and the crawler API are reachable
only inside the Docker network. If you use `ufw`, note that Docker's published
ports bypass its rules.

## Email

Emails go to the application log until you configure SMTP. Password resets, data
exports and the contact form need it. Any SMTP provider works:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="equalsite@example.com"
SUPPORT_EMAIL=help@example.com
```

Apply changes to `.env` with `docker compose -f compose.prod.yaml up -d`.

## Behind an existing reverse proxy

If nginx, Traefik or similar already handles TLS on the machine, let Caddy listen
on plain HTTP on another port and proxy to it:

```dotenv
SITE_ADDRESS=:80
HTTP_PORT=8080
HTTPS_PORT=8443
APP_URL=https://audits.example.com
```

Your proxy must pass on the `Host` and `X-Forwarded-Proto` headers and allow
WebSocket upgrades on `/app/`. Caddy trusts forwarded headers from private
addresses only.

## Storing scan artifacts in S3

Scan results are kept in the `audit-artifacts` Docker volume. To use an
S3-compatible bucket instead, set `AUDIT_ARTIFACTS_DRIVER=s3` and the other
`AUDIT_ARTIFACTS_*` values. Existing artifacts are not moved for you.

## Public pages

The Terms, Privacy Policy and Accessibility Statement are generic starting points,
not legal advice. If other people use your instance, review them in
`apps/web/resources/js/pages/` and rebuild. Under the AGPL, if you run a modified
version for others you must also offer them its source: set `APP_SOURCE_URL`.

## Upgrade

Back up first, then:

```bash
git pull
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml up -d
```

Expect a short interruption while containers restart. Read
[CHANGELOG.md](../CHANGELOG.md) for anything that needs action.

## Back up and restore

Back up the database and your `.env`:

```bash
docker compose -f compose.prod.yaml exec -T mysql \
  sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction "$MYSQL_DATABASE"' \
  | gzip > equalsite-$(date +%F).sql.gz
```

Reports are stored in the database. The `audit-artifacts` volume holds the raw
scan output and screenshots; back it up too if you want to keep those.

To restore, start from the same `.env`:

```bash
docker compose -f compose.prod.yaml stop web horizon crawler-listen
gunzip -c equalsite-2027-01-01.sql.gz | docker compose -f compose.prod.yaml exec -T mysql \
  sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
docker compose -f compose.prod.yaml up -d
```

Try a restore once before you depend on it.

## Troubleshooting

Start with `docker compose -f compose.prod.yaml ps` and
`docker compose -f compose.prod.yaml logs <service>`.

| Symptom | Look at |
|---------|---------|
| `web` keeps restarting | `logs web`. Usually a missing value in `.env` or a failed migration. |
| No certificate | `logs caddy`. DNS must point here and port 80 must be reachable. |
| Audits stay queued | `logs crawler-worker`. |
| Audits run but progress never updates | `logs crawler-listen`, then `logs soketi`. Behind a proxy, check that WebSockets are allowed on `/app/`. |
| Audit completes but the report is empty | `logs horizon`. It imports the results. |
| `crawler-api` is unhealthy | `logs crawler-api`. It checks Redis and that it can write to artifact storage. |

Laravel's own log is inside the container:
`docker compose -f compose.prod.yaml exec web tail -n 100 storage/logs/laravel.log`.

### Blocking a domain

To refuse scans of a domain:

```bash
docker compose -f compose.prod.yaml exec web php artisan tinker \
  --execute 'App\Models\DomainBlock::create(["domain" => "example.com"]);'
```

The match is exact, so add `www.example.com` separately.
