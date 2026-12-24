---
name: pos-deploy
description: Deploy Games Spot EG / POS staging via Docker Compose (spot-staging). Use when deploying posgamesspoteg, gamesspoteg, POS, storefront, or spot-staging.
---

# Deploy (posgamesspoteg → spot-staging)

Never write passwords or private keys here; authenticate with the deploy key / `deploy/staging/.vps-secrets.env` — never `-pw` in chat. Generic procedure: skill `deploy`.

## Project values

| Key | Value |
|-----|-------|
| SSH target | `root@82.29.178.160` (port `22`; auth via key / `deploy/staging/.vps-secrets.env`) |
| App root on server | `/opt/spot-staging` (`pos/` checkout inside) |
| Backend path / repo / branch | `/opt/spot-staging/pos/` → `MakiOmar/posgspot` / `master` |
| Frontend path / repo / branch | `storefront/` image from same tree when shop changes; skip rebuild for POS-only |
| Hosting type | `docker compose` |
| Backup folder on server | `/opt/spot-staging/data/dumps` (outside container web root) |
| Smoke-test URLs | `https://pos.gamesspoteg.com/login`, `https://gamesspoteg.com/`, `https://pos.gamesspoteg.com/api/storefront/v1/settings` |
| Frontend build | image rebuild via compose when storefront changes |
| Auth | key / `deploy/staging/.vps-secrets.env` |

## Order (stop and report at the first failure)

1. **Local:** tests and build pass; commit; push every repo involved (submodules first, then the parent repo).
2. **Pre-flight:** confirm the server can reach the database (e.g. `php artisan tinker --execute='DB::select("select 1");'` inside the POS container). If it fails, stop — credentials are fixed by the user, not over SSH.
3. **Backup:** dump the live database to `/opt/spot-staging/data/dumps/prod-backup-<timestamp>.sql`; archive uploaded files if they will be replaced.
4. **Data sync (only when the user asked):** confirm it overwrites live data, import, extract uploads, then rewrite local URLs in stored content (dry run → real run → dry run shows nothing left) and clear the cache.
5. **Backend:** in the POS service/tree — `git pull && composer install --no-dev --optimize-autoloader --no-interaction && php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan storage:link --force` (or the compose equivalent).
6. **Frontend:** rebuild the storefront image only when shop code or its env changed; skip for POS-only deploys.
7. **Smoke test** every URL in Project values.

### Docker compose

- Rebuild one service with `docker compose up -d --build --no-deps <service>`; without `--no-deps` Compose also recreates its dependencies.
- If containers run `artisan optimize` at boot, use `cache:clear` for data, not `optimize:clear`.
- `.env` is read at container start: recreate the container after changing it.
- Storefront SSR must set `STOREFRONT_API_BASE_INTERNAL=http://pos:8080` so Node calls POS on the Docker network; `PUBLIC_API_BASE` stays the public Cloudflare URL. After compose changes, copy `deploy/staging/docker-compose.yml` to `/opt/spot-staging/docker-compose.yml` then recreate storefront.

## Windows tooling

- `plink -batch -ssh -P 22 root@82.29.178.160 -m script.sh` (temp script outside the repo). Pageant or key, never `-pw`.
- `mysqldump` in PowerShell: long flags (`--host=127.0.0.1 --port=3306`); `--single-transaction --no-tablespaces`; cache/session tables with `--no-data`.
- Large uploads: prefer Git's `C:\Program Files\Git\usr\bin\tar.exe` and verify with `-tf`.

## Never

- Edit code on the server or upload locally built bundles.
- Leave dumps or credential files on the server.
- Run `migrate:fresh` or import over live data without step 3.
