# Must match the exact playwright version in package.json: the image ships the
# browser build that version expects.
FROM mcr.microsoft.com/playwright:v1.66.1-jammy AS base

WORKDIR /app

RUN npm install -g pnpm@10.33.2

RUN pnpm config set store-dir /pnpm-store

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
COPY services/playwright-spider/package.json ./services/playwright-spider/package.json

# Optional future shared packages
COPY packages/types/package.json ./packages/types/package.json
COPY packages/eslint-config/package.json ./packages/eslint-config/package.json
COPY packages/tsconfig/package.json ./packages/tsconfig/package.json

# Install dependencies
RUN pnpm install --frozen-lockfile --filter @equalsite/playwright-spider

# Copy actual source code
COPY . .

WORKDIR /app/services/playwright-spider

FROM base AS production

RUN pnpm build

# Same uid/gid as the web image's www user — see the shared audit-artifacts
# volume in compose.prod.yaml.
ENV HOME=/home/crawler
RUN mkdir -p "$HOME" storage /shared/audit-artifacts \
    && chown -R 1000:1000 "$HOME" storage /shared/audit-artifacts
USER 1000:1000

CMD ["node", "dist/server.js"]
