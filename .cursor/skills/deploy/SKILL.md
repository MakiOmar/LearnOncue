---
name: deploy
description: Deploy or release this project to staging/production via git, with backups and smoke tests. Use when the user asks to deploy, release, go live, or sync data to a server.
---

# Deploy

Fill in **Project values** once per project in `.cursor/skills/deploy/SKILL.md`. Never put passwords or private keys in this file; the user supplies secrets per session (or from a gitignored local secrets file). Known apps use named skills instead: `pos-deploy` (Games Spot EG) and `credocode-deploy` (Credocode / itqandev).

## Project values

| Key | Value |
|-----|-------|
| SSH target | `{{user}}@{{host}}` (port `{{port}}`) |
| App root on server | `{{app_root}}` |
| Backend path / repo / branch | `{{backend_path}}` → `{{backend_repo}}` / `{{branch}}` |
| Frontend path / repo / branch | `{{frontend_path}}` → `{{frontend_repo}}` / `{{branch}}` |
| Hosting type | `shared (git pull + build)` or `docker compose` |
| Backup folder on server | `{{backup_dir}}` (outside the web root) |
| Smoke-test URLs | `{{api_health_url}}`, `{{site_url}}`, `{{admin_login_url}}` |
| Frontend build | `{{frontend_build_cmd}}` (e.g. type-check + client/server build) |
| Node on server (shared hosts) | `{{node_path_export}}` if the host needs a non-default Node (often empty) |
| Auth | key/Pageant preferred; else gitignored secrets file path `{{secrets_file}}` |

## Order (stop and report at the first failure)

1. **Local:** tests and build pass; commit; push every repo involved (submodules first, then the parent repo).
2. **Pre-flight:** confirm the server can reach the database (e.g. `php artisan tinker --execute='DB::select("select 1");'`). If it fails, stop — credentials are fixed by the user, not over SSH.
3. **Backup:** dump the live database to `{{backup_dir}}/prod-backup-<timestamp>.sql`; archive uploaded files if they will be replaced.
4. **Data sync (only when the user asked):** confirm it overwrites live data, import, extract uploads, then rewrite local URLs in stored content (dry run → real run → dry run shows nothing left) and clear the cache.
5. **Backend** (in the backend path):
   `git pull && composer install --no-dev --optimize-autoloader --no-interaction && php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan storage:link --force`
6. **Frontend** (in the frontend path, when the change needs it): apply `{{node_path_export}}` if set; `git pull && npm ci`; run `{{frontend_build_cmd}}` (must report 0 type errors). Build-time `VITE_*` values come from the server's `.env.production`; rebuild when they change. Restart Node the way the host expects (e.g. `mkdir -p tmp && touch tmp/restart.txt` on shared hosts).
7. **Smoke test** every URL in Project values.

### Docker compose hosts

- Rebuild one service with `docker compose up -d --build --no-deps <service>`; without `--no-deps` Compose also recreates its dependencies.
- If containers run `artisan optimize` at boot, use `cache:clear` for data, not `optimize:clear`.
- `.env` is read at container start: recreate the container after changing it.
- When a storefront SSR container must call the API on the compose network, set an internal base URL for Node (e.g. `STOREFRONT_API_BASE_INTERNAL=http://<api-service>:<port>`) and keep the public browser API URL separate. After compose changes, copy the committed compose file to the app root on the server, then recreate the affected service.
- Skip rebuilding a service when the change does not touch it (e.g. API-only deploys).

### Shared hosting notes

- Use the host's Node binary on PATH when documented in Project values.
- Prefer the project's real frontend scripts (often separate client/server builds) over a broken aggregate `npm run build`.

## Windows tooling

- Run remote commands from a temp script outside the repo: `plink -batch -ssh -P <port> <user>@<host> -m script.sh`. Prefer Pageant or a key. If the host only allows password auth, read the password from the gitignored `{{secrets_file}}` at deploy time — never store it in this skill, never commit the secrets file, never paste it into chat.
- `mysqldump` in PowerShell: use long flags (`--host=127.0.0.1 --port=3306`); `-h127.0.0.1` gets mangled. Add `--single-transaction --no-tablespaces`, and dump cache/session tables with `--no-data`.
- If Windows `tar.exe` fails on large upload folders, use Git's `C:\Program Files\Git\usr\bin\tar.exe` and verify the file count with `-tf` before uploading.
- If `npm ci` hangs, find the busy install script from a second session: `ps -eo pid,etime,%cpu,args --sort=-%cpu | head -n 10`.

## Never

- Edit code on the server or upload locally built bundles.
- Leave dumps or credential files (e.g. a temp `my.cnf`) on the server.
- Run `migrate:fresh` or import over live data without step 3.
- Commit secrets files or echo secrets into logs/chat.
