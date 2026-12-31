# LearnOnCue agent instructions

Read `.cursor/rules/core/00-router.mdc` first. Then read every matching rule under `.cursor/rules/` before editing. If a task matches a skill in `.cursor/skills/`, read and follow that `SKILL.md`. For optimization, hardening, correctness, or rules follow-up, read `docs/OPTIMIZATION.md` and continue from the first incomplete item.

Commit, push, or deploy only when the user asks.

## Stack

| Surface | Path | Runtime |
|---|---|---|
| Laravel API | `backend/` | PHP 8.2+, Composer |
| Public catalog | `public-website/` | Nuxt 3 |
| Admin and teacher dashboard | `frontend/` | Vue 3 + Vite, `base: '/dashboard/'` |

Local browsers call same-origin `/api`. Production browsers call `https://learnoncueapi.itqandev.com/api`. Operator details live in `docs/CONFIGURATION.md`.

Local checkout may be on `master`. Production tracks `main`. Push the release to `origin/main` before a server pull.

## Commands

```bash
# API tests (SQLite in-memory; no MySQL required)
cd backend && php artisan test

# Dashboard production build. `npm run build` still fails vue-tsc.
cd frontend && npm run build-only

# Public site
cd public-website && npm run build
```

Local dev, when verifying UI:

- API: `cd backend && php artisan serve --host=127.0.0.1 --port=8000`
- Dashboard: `cd frontend && npm run dev` (`http://localhost:5173/dashboard/`)
- Public site: `cd public-website && npm run dev` (`http://localhost:3000/`)

## Rules and skills

- Project rules: `.cursor/rules/`
- Project skills: `.cursor/skills/`
- Optimization follow-up: `docs/OPTIMIZATION.md`
- Deploy: `.cursor/skills/learnoncue-deploy/SKILL.md`
- Admin UI lives in `frontend/src/views/` and `frontend/src/layouts/`, not `pages/admin/`. Still apply the `admin/` pack there.

Do not commit `.env`, `.cursor.zip`, dumps, or secrets files.

## Cursor Cloud specific instructions

Cloud agents clone this repository. They only see `.cursor/rules` and `.cursor/skills` after those files are committed and pushed.

Environment setup is in `.cursor/environment.json`. After clone, dependencies should already be installed. If they are not:

```bash
bash .cursor/cloud-install.sh
```

Run `cd backend && php artisan test` before claiming a backend change works. For UI changes, start the three local servers above and exercise the changed flow.

Do not deploy from a Cloud Agent unless the user asks. If they do, follow `learnoncue-deploy`. Cloud VMs are Linux: use `ssh`/`scp`, not PuTTY. Read deploy credentials from Cloud Agent secrets, never from a Windows path and never paste them into chat.

Deploys dump the production database before any migration, following `learnoncue-deploy`. Do not dump production outside a deploy unless the user explicitly asks for a backup.
