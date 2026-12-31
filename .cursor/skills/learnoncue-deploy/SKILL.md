---
name: learnoncue-deploy
description: Deploy LearnOnCue to Hostinger via git pull and build. Use when deploying LearnOnCue, learnoncue.itqandev.com, or learnoncueapi.itqandev.com.
---

# Deploy LearnOnCue

Git-only. Never edit code on the server or upload a local build. Never paste the SSH password, database password, or API tokens into chat or this skill. Generic procedure: skill `deploy`. Same Hostinger account notes: skill `credocode-deploy`.

## Project values

| Key | Value |
|-----|-------|
| SSH target | `u605441708@93.127.205.20` (port `65002`) |
| Public site and dashboard | `https://learnoncue.itqandev.com` |
| Laravel API | `https://learnoncueapi.itqandev.com` |
| API clone | `~/domains/learnoncueapi.itqandev.com/app` on branch `main` |
| Public clone | `~/domains/learnoncue.itqandev.com/app` on branch `main` |
| API web root | `~/domains/learnoncueapi.itqandev.com/public_html` → `app/backend/public` |
| Dashboard web path | `~/domains/learnoncue.itqandev.com/public_html/dashboard` → `app/frontend/dist` |
| Passenger file | copy committed `deploy/learnoncue-public.htaccess` to `~/domains/learnoncue.itqandev.com/public_html/.htaccess` |
| Repo | `https://github.com/MakiOmar/LearnOncue.git` |
| Hosting type | shared (git pull + build) |
| Backup folder | `~/tmp-learnoncue-deploy/` |
| Node | `export PATH=/opt/alt/alt-nodejs20/root/bin:$PATH` |
| Auth | Prefer an SSH key. On Windows, Pageant or the gitignored Credocode `docs/secrets.txt` (`ssh root pass:` line). On Linux or a Cloud Agent, use the key or the `LEARNONCUE_SSH_PASSWORD` secret. Never print the password. |
| Smoke tests | `https://learnoncueapi.itqandev.com/up`, `https://learnoncue.itqandev.com/`, `https://learnoncue.itqandev.com/dashboard/login`, `https://learnoncue.itqandev.com/dashboard/setup` |

Local checkout may be on `master`. The server tracks `main`. Push the commit to `main` before pulling.

## Production wiring

- Browsers call `https://learnoncueapi.itqandev.com/api` directly. A same-origin Apache `[P]` proxy on this host redirects to the API subdomain and breaks browser `fetch`.
- API `.env`: `CORS_ALLOWED_ORIGINS=https://learnoncue.itqandev.com`. Then `php artisan config:cache`.
- API `.env` also needs `FAWRY_MERCHANT_CODE`, `FAWRY_SECURITY_KEY`, `FAWRY_STAGING`, `FAWRY_CALLBACK_URL`, `QUEUE_CONNECTION=database`, and `DB_QUEUE_RETRY_AFTER=120`.
- Hostinger cron, every minute: `php artisan schedule:run` in the API clone, and a locked `php artisan queue:work --stop-when-empty --max-time=50` so workers do not overlap.
- Dashboard build: `VITE_API_URL=https://learnoncueapi.itqandev.com/api npm run build-only`. `npm run build` still fails `vue-tsc`; do not use it until that is fixed.
- Nuxt production env comes from the Passenger file: `NUXT_PUBLIC_API_BASE` and `NUXT_PUBLIC_API_SERVER_BASE` are the API subdomain. Restart with `mkdir -p tmp && touch tmp/restart.txt` in `public-website`.
- Local development still uses same-origin `/api`.

## Order (stop and report at the first failure)

1. **Local:** commit and push the release to `origin/main`.
2. **Pre-flight:** `php artisan tinker --execute='DB::select("select 1");'` in `app/backend`. If it fails, stop.
3. **Backup (always, before any migration):** dump the live database on the server to `~/tmp-learnoncue-deploy/prod-backup-<timestamp>.sql`. Archive uploads if they will be replaced. Read DB credentials from the API `.env` on the server; never print them. After `mysqldump`, fail the deploy if the dump file is missing or empty. Verify with file size (`test -s` and `ls -l` / `stat`), not the `mysqldump` exit code alone. Never `migrate:fresh` or import over live data without that backup.
4. **API** (`~/domains/learnoncueapi.itqandev.com/app/backend`):
   - `git pull && composer install --no-dev --optimize-autoloader --no-interaction`
   - print `php artisan migrate:status`
   - if any pending migration is irreversible (`down()` throws, or drops data that `down()` cannot restore) and no same-day backup file exists under `~/tmp-learnoncue-deploy/`, refuse `migrate --force` and stop
   - then `php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. **Public site and dashboard** (`~/domains/learnoncue.itqandev.com/app`), only when that code changed:
   - `export PATH=/opt/alt/alt-nodejs20/root/bin:$PATH`
   - `git pull`
   - `cd public-website && npm ci && npm run build`
   - `cd ../frontend && npm ci && VITE_API_URL=https://learnoncueapi.itqandev.com/api npm run build-only`
   - from the app clone root (not `frontend/`), copy `deploy/learnoncue-public.htaccess` over `public_html/.htaccess` (includes dashboard security headers for `/dashboard`)
   - keep the `public_html/dashboard` symlink pointed at `frontend/dist`
   - `mkdir -p public-website/tmp && touch public-website/tmp/restart.txt`
6. **Smoke test** the URLs above. A CORS preflight from `https://learnoncue.itqandev.com` to `/api/settings` must include that origin. After deploy, verify headers with curl (not PHPUnit):
   - `curl -sI https://learnoncue.itqandev.com/dashboard/login` must include `x-frame-options: DENY` and the other dashboard headers from `deploy/learnoncue-public.htaccess`
   - `curl -sI https://learnoncue.itqandev.com/` and `curl -sI https://learnoncueapi.itqandev.com/up` should not include `x-powered-by` (Nitro plugin on the site; `backend/public/.user.ini` sets `expose_php=Off` on the API — if the header persists, set `expose_php=Off` in hPanel PHP settings for the API domain)
   Do not create the first admin; the operator completes `/dashboard/setup`.

Skip the public rebuild when the change is API-only.

## Windows tooling

- Temp scripts outside the repo, uploaded with `pscp`, run with `plink -batch -ssh -P 65002`. Write those scripts with LF endings.
- SSH to this host often times out; retry immediately, then wait and retry.
- Run `mysqldump` on the server, not from Windows.

## Linux and Cloud Agent tooling

- Use `ssh -p 65002` and `scp -P 65002`. Prefer a key. If password auth is required, read `LEARNONCUE_SSH_PASSWORD` from the environment or Cloud Agent secrets.
- Do not use a Windows secrets-file path from a Linux VM.
- Temp scripts stay outside the repo, use LF endings, and are deleted after the run.

## Dashboard security headers

Committed in `deploy/learnoncue-public.htaccess` (scoped with `SetEnvIf Request_URI "^/dashboard"`). They deploy with step 5’s copy to `public_html/.htaccess`. Do not paste a separate block by hand and do not put headers inside `public_html/dashboard` (that path is a symlink to `frontend/dist` and is wiped on build). The API sends its own headers from Laravel. Do not invent a CSP for the dashboard here.

Nginx (reference only; this host uses Apache/Passenger):

```
location /dashboard {
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    alias /var/www/learnoncue/frontend/dist;
    try_files $uri $uri/ /dashboard/index.html;
}
```

## Never

- Edit code on the server or upload locally built bundles.
- Leave dumps, `.env` files, or deploy scripts on the server.
- Run `migrate --force` without a verified non-empty dump from this deploy.
- Run `migrate:fresh` or import over live data without that backup.
- Print secrets, or invent first-run admin credentials.
