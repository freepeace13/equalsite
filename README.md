<div align="center">

<img src="docs/images/logo.svg" alt="" width="72" height="72">

# Equalsite

**Find out who your website is locking out, and what to fix first.**

Open source, self-hosted accessibility auditing for whole websites.

[![tests](https://github.com/freepeace13/equalsite/actions/workflows/tests.yml/badge.svg)](https://github.com/freepeace13/equalsite/actions/workflows/tests.yml)
[![linter](https://github.com/freepeace13/equalsite/actions/workflows/lint.yml/badge.svg)](https://github.com/freepeace13/equalsite/actions/workflows/lint.yml)
[![License: AGPL v3](https://img.shields.io/badge/license-AGPL--3.0-blue.svg)](LICENSE)

[Quick start](#quick-start) · [Self-hosting guide](docs/self-hosting.md) · [Configuration](docs/configuration.md) · [Contributing](CONTRIBUTING.md)

</div>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/report-dark.png">
  <img src="docs/images/report-light.png" alt="An Equalsite report for an example bakery website: a health score of 83, four issues found across eight pages, and the issues grouped by who they affect, starting with two critical problems for screen reader users.">
</picture>

Give Equalsite a URL. It crawls the site in a real browser, checks every page it
visits against WCAG 2.2 A and AA rules with
[axe-core](https://github.com/dequelabs/axe-core), and turns the results into one
prioritised report. It runs on your own server, with no paid plans and no locked
features.

## Why Equalsite

- **See the whole site, not one page.** It follows links from your start page, up to
  30 pages per audit by default. You set the depth and which paths to include or skip.
- **Know who is affected.** Issues are grouped by the people they block, such as screen
  reader and keyboard users, instead of listed by rule ID.
- **Fix each problem once.** The same issue on many pages becomes one entry, with its
  impact, the affected elements and guidance.
- **Watch progress over time.** Every site gets a health score, a trend and a full
  audit history.
- **Hand it to your team.** Export a report as Markdown and paste it into your issue
  tracker.
- **Keep your data.** Reports stay in your own database and storage.

Scans stream to the page live, so you can see problems as they are found:

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/progress-dark.png">
  <img src="docs/images/progress-light.png" alt="The audit progress page, showing a progress bar, counts of pages found and scanned, and a list of pages with the number of issues on each.">
</picture>

> [!NOTE]
> Automated checks find only some accessibility problems. Use Equalsite alongside
> manual testing, not as proof of compliance.

## Quick start

You need a Linux machine with Docker Compose 2.24+ and about 8 GB of RAM.

```bash
git clone https://github.com/freepeace13/equalsite.git
cd equalsite
./scripts/setup-env.sh audits.example.com    # or: localhost
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml up -d
```

Open your domain, create an account and run your first audit. The first build takes a
while because it downloads Chromium.

> [!IMPORTANT]
> Once you have your account, set `REGISTRATION_ENABLED=false` in `.env` and run the
> `up -d` command again. Anyone with an account can make your server request URLs,
> including ones on your private network.

The [self-hosting guide](docs/self-hosting.md) covers HTTPS, email, reverse proxies,
upgrades and backups. All settings are in [configuration](docs/configuration.md).

## How it works

```mermaid
flowchart LR
    UI[Browser] -->|HTTP| Web[Laravel app]
    Web -->|start / cancel| API[Crawler API]
    API -->|BullMQ job| Worker[Crawler worker<br/>Playwright + axe-core]
    Worker -->|progress events| Redis[(Redis Stream)]
    Worker -->|scan results| Files[(Volume or S3)]
    Redis --> Listener[spider:listen]
    Listener --> Soketi -->|WebSocket| UI
    Listener --> Horizon[Horizon jobs]
    Files --> Horizon
    Horizon --> DB[(MySQL)]
    Web --> DB
```

| Path | What it is |
|------|------------|
| [`apps/web`](apps/web/README.md) | Laravel 13 and React 19 (Inertia) app: accounts, orchestration, reports |
| [`services/playwright-spider`](services/playwright-spider/README.md) | Node crawler API and worker |
| [`packages/ui`](packages/ui/README.md) | Shared React components, with Storybook |
| `packages/types` | TypeScript contracts for API payloads and events |

More detail is in [docs/architecture.md](docs/architecture.md).

## Development

You need Docker, Node 22+ and pnpm 10.

```bash
make setup                              # .env, dependencies, containers, database
pnpm --filter @equalsite/web dev        # Vite, on the host
```

Open <http://equalsite.localhost>. Run `make help` for other commands and see
[CONTRIBUTING.md](CONTRIBUTING.md) for tests and conventions.

## Contributing

Bug reports, ideas and pull requests are welcome. Start with
[CONTRIBUTING.md](CONTRIBUTING.md). Report security problems privately, as described
in [SECURITY.md](SECURITY.md).

## License

Equalsite is licensed under the [GNU Affero General Public License v3.0](LICENSE).
You can use, change and share it freely. If you run a modified version as a service
for others, you must offer them its source code.

`apps/web` started from the MIT-licensed
[Laravel React starter kit](https://github.com/laravel/react-starter-kit).
