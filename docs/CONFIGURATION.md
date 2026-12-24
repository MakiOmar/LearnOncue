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

`contact_email` stays admin-only and is not included in the public payload. Admins update the values with `PUT /api/settings`. Logo and hero image URLs can be chosen from the media library on the site settings screen.

Currency settings are read with `GET /api/currencies/settings` and updated with `PUT /api/currencies/settings`. The payload includes `default_currency_id` and `api_key_set`. The stored `api_key` is never returned. Sending a blank `api_key` leaves the saved key unchanged.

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
