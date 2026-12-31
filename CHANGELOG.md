# Changelog

## 1.0.0 - 2027-01-01

Equalsite is now open source under the AGPL-3.0 and built for self-hosting.

### Added

- `scripts/setup-env.sh` creates a production `.env` with generated secrets.
- `REGISTRATION_ENABLED` turns off sign-up.
- Scan artifacts can be stored in a Docker volume. S3 is now optional.
- Database migrations run when the `web` container starts.
- `security.txt` and the public pages show the instance's own contact address.
- Self-hosting and configuration guides.

### Changed

- Every account has access to everything: no site limit, and full audit history.
- WebSockets use the site's own domain, so a second domain is no longer needed.
- WebSocket settings are read at runtime, so one image works on any domain.
- The production crawler no longer runs as root.

### Removed

- Paddle billing, Free and Pro plans, and the refund policy page.

### Fixed

- A site that can't be reached is reported as failed. Before, an error page could be
  audited in its place and given a score.
- An audit in which no page could be scanned fails instead of scoring 100.
- "View report" appears once the report is ready. Before, clicking it straight away
  could show a 404 page.
- The start page is no longer scanned twice on `http://` sites.
- Dates on the dashboard, sites and audits pages show the right month.
- The browser tab icon is Equalsite's own.

### Upgrading an existing install

- Migrating drops the `plan` column and any **empty** billing tables. Tables with
  payment records are kept; export and drop them yourself when you no longer need them.
- Remove `MONETIZATION_ENABLED`, `CASHIER_*`, `PADDLE_*` and `SOKETI_DOMAIN` from
  `.env`. The separate WebSocket DNS record is no longer used.
- `AUDIT_ARTIFACTS_DRIVER` now also controls the crawler. Keep it set to `s3` if your
  artifacts are in a bucket.
- The crawler now runs as uid 1000. Fix the ownership of an existing storage volume:
  `docker compose -f compose.prod.yaml run --rm --user root crawler-worker chown -R 1000:1000 storage`
