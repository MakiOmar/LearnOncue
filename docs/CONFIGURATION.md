# LearnOnCue configuration

## Domain layout

- `/` serves the Nuxt public catalog.
- `/dashboard` serves the Vue admin and teacher app.
- `/api` proxies to Laravel.

Vue is built with `base: '/dashboard/'`. Both frontends should call the same-origin `/api`.

Set `frontend/.env` to `VITE_API_URL=/api`. Direct browser calls to `http://localhost:8000/api` fail under deny-by-default CORS.

Production hosts:

- Public site and dashboard: `https://learnoncue.itqandev.com`
- Laravel API: `https://learnoncueapi.itqandev.com`

Hostinger turns an Apache `[P]` rewrite into a cross-origin redirect, so production browsers call `https://learnoncueapi.itqandev.com/api` directly. Set `CORS_ALLOWED_ORIGINS=https://learnoncue.itqandev.com` on the API host and rebuild the dashboard with `VITE_API_URL=https://learnoncueapi.itqandev.com/api`. Nuxt uses the same API URL for `NUXT_PUBLIC_API_BASE` and `NUXT_PUBLIC_API_SERVER_BASE`. The committed Apache/Passenger file is `deploy/learnoncue-public.htaccess`.

## First-run setup

`POST /api/setup` creates the platform admin and site settings, then writes `install_completed_at`. A second setup request returns `409`.

## Feature and video settings

Site branding lives in `site_settings`. `GET /api/settings` returns the public keys:

- `site_name`, `site_name_ar`, `site_tagline`, `site_tagline_ar`
- `logo_url`, `primary_color`, `accent_color`
- `hero_title`, `hero_title_ar`, `hero_subtitle`, `hero_subtitle_ar`, `hero_image_url`
- `footer_text`, `footer_text_ar`
- `social_facebook`, `social_x`, `social_youtube`, `social_instagram`
- `contact_phone`, `default_language`, `video_providers`
- `search_indexing_enabled` (boolean, default `true`)
- `current_academic_year` (`YYYY/YYYY`, default `2026/2027`)

`contact_email` stays admin-only and is not included in the public payload. Admins update the values with `PUT /api/settings`.

When `search_indexing_enabled` is `false`, the public site sends `noindex, nofollow` in the robots meta tag and `X-Robots-Tag`, and `/robots.txt` returns `Disallow: /`. The dashboard stays `noindex` in every case.

Public catalog helpers:

- `GET /api/public/home` returns approved teacher, published course, published lesson, and active enrollment counts.
- `GET /api/teachers` returns approved teachers with name, photo, course count, and student count. Emails and phones are omitted.

Gumlet secrets stay on the server:

- `GUMLET_API_KEY`
- `GUMLET_SIGNING_SECRET`
- `GUMLET_API_BASE`
- `GUMLET_PLAYBACK_BASE`

Self-hosted lesson videos use the private `lesson_videos` disk.

## Academic year, payments, and sessions

Admin sets the current academic year as `YYYY/YYYY`. Student catalog, enroll, and checkout fail closed if the year is missing. After the first stage and level are saved, students cannot change them until the next academic year is started. Admins can update a student's stage and level from user management.

Paid courses are one-time for the current academic year. Teachers choose `checkout_methods`: `manual`, `fawry`, or `both`. Default is `manual`. Fawry charges in EGP only.

Fawry keys live in the API `.env` and `config/fawry.php`:

- `FAWRY_MERCHANT_CODE`
- `FAWRY_SECURITY_KEY`
- `FAWRY_STAGING` (`true` uses `https://atfawry.fawrystaging.com`)
- `FAWRY_CALLBACK_URL=https://learnoncueapi.itqandev.com/api/payments/fawry/webhook`

Register the callback with Fawry. Access is granted only after Notification V2 signature verification and Get Payment Status V2 `PAID`. Simulated purchase and refund stay disabled.

Student login keeps one live token, about 7 days. Teachers and admins keep multiple sessions. One student playback lock lasts about 120 seconds without a heartbeat.

Named rate limits: checkout, payment refresh, Fawry webhook, login, and playback start. Numbers come from `config/http-rate-limits.php` and the matching `*_RATE_LIMIT_PER_MINUTE` env keys. Trusted proxies are enabled so limiter keys use the client IP.

Bulk year rollover, pending expiry, and Fawry cancel run on the queue. Set `QUEUE_CONNECTION=database` and `DB_QUEUE_RETRY_AFTER=120`.

## CORS

Production CORS is deny-by-default. Set `CORS_ALLOWED_ORIGINS` only when a browser client is not same-origin. The live public site needs `CORS_ALLOWED_ORIGINS=https://learnoncue.itqandev.com`.

## Agent and cloud setup

Agents follow `AGENTS.md` plus the committed `.cursor/rules` and `.cursor/skills` trees. Cloud Agents also read `.cursor/environment.json`, which installs PHP, Composer, and the frontend dependencies.

Production deploys use `.cursor/skills/learnoncue-deploy/SKILL.md`. Dump the live database only when the operator explicitly asks for a backup.

## Existing data

```bash
php artisan learnoncue:confirm-admin admin@example.com
```

This keeps the chosen admin, demotes other privileged accounts, maps legacy teacher roles, and leaves courses and enrollments in place.
