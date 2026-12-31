# Contributing to Equalsite

Thanks for helping out. For anything bigger than a small fix, please open an issue
first so we can agree on the approach before you spend time on it.

## Set up

You need Docker, Node 22+ and pnpm 10. PHP 8.3+ and Composer are needed only to run
the web app's tests outside Docker.

```bash
make setup
pnpm --filter @equalsite/web dev
```

The app is at <http://equalsite.localhost>. Vite has to run on your machine rather
than in the container. Horizon and the crawler event listener start with the `web`
container.

## Check your change

CI runs the same commands.

```bash
# Web app, from apps/web
DB_CONNECTION=sqlite DB_DATABASE=:memory: ./vendor/bin/pest
composer lint:check
pnpm format:check
pnpm typecheck

# Whole workspace, from the repository root
pnpm lintcheck
pnpm --filter @equalsite/playwright-spider exec playwright install chromium   # once
pnpm --filter @equalsite/playwright-spider test --run
pnpm --filter @equalsite/playwright-spider typecheck
pnpm --filter @equalsite/ui typecheck
```

`composer lint`, `pnpm format` (both in `apps/web`) and `pnpm lint` fix most style
problems.

## Guidelines

- Add or update tests for behaviour you change.
- Keep pull requests to one topic, and say why the change is needed.
- Change event and payload shapes in `packages/types` first, then in the crawler and
  Laravel.
- Read `packages/ui/README.md` before adding a component and `docs/style-guide.md`
  before UI work. The interface has to meet WCAG 2.2 AA itself.
- New settings need an entry in both `.env` examples and in `docs/configuration.md`.
- Don't commit `.env` files or credentials.

## License

By contributing, you agree that your work is licensed under the
[AGPL-3.0](LICENSE), like the rest of the project.
