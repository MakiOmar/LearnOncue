---
name: credocode-deploy
description: Deploy Credocode / itqandev on shared hosting via git pull and build. Use when deploying credocode or itqandev.
---

# Deploy (credocode → itqandev)

Full runbook notes in the project: `docs/DEPLOY.md`. Never paste the SSH password into chat or this skill. Generic procedure: skill `deploy`.

## Project values

| Key | Value |
|-----|-------|
| SSH target | `u605441708@93.127.205.20` (port `65002`) |
| App root on server | `~/domains/itqandev.com/` |
| Backend path / repo / branch | `~/domains/itqandev.com/backend/` → `itqandev-backend` / `master` → `https://base.itqandev.com` |
| Frontend path / repo / branch | `~/domains/itqandev.com/nodejs/` → `itqandev-website` / `master` → `https://itqandev.com` |
| Hosting type | shared (git pull + build) |
| Backup folder on server | `~/tmp-itqandev-deploy/` |
| Smoke-test URLs | `https://base.itqandev.com/api/public/ping`, `https://itqandev.com/en/`, admin login, one form |
| Frontend build | `npm run build.types && npm run build.client && npm run build.server` (not `npm run build` — lint still fails) |
| Node on server | `export PATH=/opt/alt/alt-nodejs20/root/bin:$PATH` |
| Auth | Read SSH password every deploy from gitignored `docs/secrets.txt` (`ssh root pass:` line). Prefer Pageant/key when available. |

## Order (stop and report at the first failure)

1. **Local:** tests and build pass; commit; push every repo involved (submodules first, then the parent repo).
2. **Pre-flight:** confirm the server can reach the database (e.g. `php artisan tinker --execute='DB::select("select 1");'`). If it fails, stop — credentials are fixed by the user, not over SSH.
3. **Backup:** dump the live database to `~/tmp-itqandev-deploy/prod-backup-<timestamp>.sql`; archive uploaded files if they will be replaced.
4. **Data sync (only when the user asked):** confirm it overwrites live data, import, extract uploads, then rewrite local URLs in stored content (dry run → real run → dry run shows nothing left) and clear the cache.
5. **Backend** (`~/domains/itqandev.com/backend/`):
   `git pull && composer install --no-dev --optimize-autoloader --no-interaction && php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan storage:link --force`
6. **Frontend** (`~/domains/itqandev.com/nodejs/`):
   `export PATH=/opt/alt/alt-nodejs20/root/bin:$PATH` then `git pull && npm ci`, then `npm run build.types && npm run build.client && npm run build.server`. Rebuild when server `.env.production` `VITE_*` values change. `mkdir -p tmp && touch tmp/restart.txt`.
7. **Smoke test** every URL in Project values.

## Windows tooling

- Read the SSH password from `docs/secrets.txt` at deploy time.
- Temp script outside the repo: `plink -batch -ssh -P 65002 -pw '<from secrets.txt>' u605441708@93.127.205.20 -m script.sh`
- Prefer Pageant/key when available; for this Hostinger account password auth via secrets.txt is the documented path.
- `mysqldump` in PowerShell: long flags (`--host=127.0.0.1 --port=3306`); `--single-transaction --no-tablespaces`; cache/session tables with `--no-data`.
- Large uploads: prefer Git's `C:\Program Files\Git\usr\bin\tar.exe` and verify with `-tf`.

## Never

- Edit code on the server or upload locally built bundles.
- Leave dumps or credential files on the server.
- Run `migrate:fresh` or import over live data without step 3.
- Commit `docs/secrets.txt` or echo secrets into logs/chat.
