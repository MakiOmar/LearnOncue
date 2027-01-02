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

Hostinger turns an Apache `[P]` rewrite into a cross-origin redirect, so production browsers call `https://learnoncueapi.itqandev.com/api` directly. Set `CORS_ALLOWED_ORIGINS=https://learnoncue.itqandev.com` on the API host and rebuild the dashboard with `VITE_API_URL=https://learnoncueapi.itqandev.com/api`. Nuxt uses the same API URL for `NUXT_PUBLIC_API_BASE` and `NUXT_PUBLIC_API_SERVER_BASE`. The committed Apache/Passenger file is `deploy/learnoncue-public.htaccess`. It is copied to `public_html/.htaccess` on deploy and sets security headers for the Vue dashboard under `/dashboard` (static SPA; Nuxt sets headers for public pages in `routeRules`). The API web root includes `backend/public/.user.ini` with `expose_php = Off` so PHP does not emit `X-Powered-By`, and `backend/public/.htaccess` unsets the header when `mod_headers` is available (belt-and-suspenders when ini is not yet read by every worker). Laravel also strips it in middleware. The public Nuxt server removes Nitro’s `X-Powered-By: Nuxt` via a Nitro `render:response` plugin.

## First-run setup

`POST /api/setup` creates the platform admin and site settings, then writes `install_completed_at`. A second setup request returns `409`. The site name is sent as `translations.{locale}.site_name`. Locale-suffixed fields such as `site_name` and `site_name_ar` return `422`.

## Feature and video settings

Site branding lives in `site_settings`. Translated text is stored in `site_setting_translations`. `GET /api/settings` returns the requested content locale on the public keys:

- `site_name`, `site_tagline`
- `logo_url`, `mobile_logo_url`, `dark_logo_url`, `dark_mobile_logo_url`, `favicon_url`, `logo_display_mode` (`image` or `text`), `logo_height_desktop`, `logo_height_mobile`, `logo_show_site_name`, `primary_color`, `accent_color`
- `hero_title`, `hero_subtitle`, `hero_image_url`
- `footer_text`
- `contact_phone`, `default_language`, `video_providers`

Social network URLs are no longer in settings. They live in the `footer_social` menu and are exposed on `GET /api/public/chrome` with the rest of the header and footer chrome.
- `search_indexing_enabled` (boolean, default `true`)
- `delete_user_content` (boolean, default `false`, admin-only)
- `current_academic_year` (`YYYY/YYYY`, default `2026/2027`)

`contact_email` stays admin-only and is not included in the public payload. Admins also receive a `translations` map keyed by locale. `PUT /api/settings` accepts that `translations` object for the text fields. Locale-suffixed keys such as `site_name_ar` return `422`. Logo, mobile logo, dark logo, dark mobile logo, favicon, and hero image URLs can be chosen from the media library on the site settings screen.

The public site, dashboard login, and admin/teacher/student layouts all read `site_name` and the logo presentation fields from `GET /api/settings` for the current content locale. Browser tab titles append that `site_name`. `logo_display_mode=image` shows the uploaded logo. On dark surfaces it uses `mobile_logo_url` on small screens, otherwise `logo_url`. On light surfaces it uses `dark_mobile_logo_url` on small screens, then `dark_logo_url`, and falls back to the matching light logo when a dark file is empty. Those surfaces are public `/login`, `/register`, and `/forgot-password`, the public 404 header, dashboard `/dashboard/login`, white public headers, and the student header. `text` shows a letter tile from the site name. `logo_show_site_name` adds the name beside an image logo. `favicon_url` sets the browser tab icon on the public site and the dashboard. The dashboard HTML is rewritten with that URL when settings are reachable at build or dev-server time, and the boot script also applies `GET /api/settings` on a cold visit. An empty value does not load `/dashboard/favicon.ico`. The public site keeps `/favicon.ico` when `favicon_url` is empty. When settings cannot be loaded, the dashboard uses the last cached name or a page label with no product name. The public site leaves the name empty until settings load. Neither app invents a product name. The site settings appearance preview uses the same logo component as the dashboard header, driven by the unsaved form values. The dashboard content-locale switcher lists only active site languages from `GET /api/languages`.

Currency settings are read with `GET /api/currencies/settings` and updated with `PUT /api/currencies/settings`. The payload includes `default_currency_id` and `api_key_set`. The stored `api_key` is never returned. Sending a blank `api_key` leaves the saved key unchanged.

When `search_indexing_enabled` is `false`, the public site sends `noindex, nofollow` in the robots meta tag and `X-Robots-Tag`, and `/robots.txt` returns `Disallow: /`. The dashboard stays `noindex` in every case. `GET /api/settings` is not edge-cacheable (private `Cache-Control`) so toggling indexing updates the header immediately rather than after a CDN TTL.

`delete_user_content` is on the **Users** tab of the dashboard site settings. While it is `false`, `DELETE /api/users/{id}` and the `delete` action of `POST /api/users/bulk-operations` return `422` when a user has courses, content, live lessons, uploaded media, enrollments, purchases, payments, payment requests, quiz attempts, lesson progress, or purchased or assigned content access. A refused bulk delete removes no one. Accounts without those records can still be deleted. When it is `true`, deleting a user permanently removes all of those records, including students' records in that teacher's courses.

Public catalog helpers:

- `GET /api/public/home` returns approved teacher, published course, published lesson, and active enrollment counts.
- `GET /api/teachers` returns approved teachers with name, photo, course count, and student count. Student count is distinct current-year enrollments with status `active` or `completed`. Emails and phones are omitted.

Gumlet secrets stay on the server:

- `GUMLET_API_KEY`
- `GUMLET_SIGNING_SECRET`
- `GUMLET_API_BASE`
- `GUMLET_PLAYBACK_BASE`

Self-hosted lesson videos use the private `lesson_videos` disk. Uploads accept `mp4`, `webm`, and `mov` only when the extension matches the detected type. The file is stored by stream, and playback streams the private file through a signed URL with range requests. Media library uploads require the same extension and detected-type match.

PHP upload limits must be set in `php.ini` or the hosting panel, because the API cannot raise them at runtime: `upload_max_filesize` of at least `500M` and `post_max_size` of at least `512M` for self-hosted videos (media library uploads alone need `100M`).

`QUEUE_CONNECTION=database` is the default. Raster image resizing after `POST /api/media/upload` runs on the queue when `MEDIA_QUEUE_IMAGE_PROCESSING` is `true` (the default). `QUEUE_CONNECTION=sync` still finishes before the HTTP response. A database or redis queue needs `php artisan queue:work` so width, height, and resized copies are written. Set `MEDIA_QUEUE_IMAGE_PROCESSING=false` to resize inline on the request. SVG uploads are stored without resizing.

`TELESCOPE_ENABLED` (default `false`) turns on Laravel Telescope request logging. Keep it off in production.

Gumlet and exchange-rate requests time out after 10 seconds (3 seconds to connect), set in `config/services.php`. All exchange-rate providers are called over HTTPS.

## Lesson access

`GET /api/lessons/{lesson}`, `GET /api/lessons/{lesson}/playback`, and lesson quizzes require an active enrollment, which a paid course grants only after a payment request is approved or an admin enrolls the student. Admins and the course's teacher can always open its lessons. Everyone else gets `403` unless the lesson has `is_preview` enabled ("Allow preview without enrollment" in the dashboard). The older `is_free` flag no longer grants access. A guest can open a published preview lesson and its playback URL without signing in. `POST /api/lessons/{lesson}/playback/start` stays authenticated.

`GET /api/courses/{course}` and `GET /api/courses/slug/{slug}` include `has_access` for the viewer and `can_access` on each lesson. For a signed-in student without access, the payload also includes `pending_payment_request` when a current-year request is waiting for review. Course payloads also include `lessons_duration_minutes` from the lesson durations, and the instructor object includes `courses_count` for publicly listed courses.

Teachers whose account is not approved can draft lessons, quizzes, and content but get `403` when publishing them, the same as for courses.

A quiz's `lesson_id` must belong to the quiz's course, or the write returns `422`. A lesson's `video_url` accepts only `http` and `https` links; an update may resend the stored value unchanged. Self-hosted streams locate the file from the lesson and asset ids. Content responses include only the teacher's `id`, `name`, and `profile_image`.

Students receive the same question shape from `GET /api/quizzes/{quiz}`, `/take`, and `/questions`. It omits correct answers and explanations, keeps only the `section`, `pool_group`, `negative_points`, and `categories` settings, shuffles ordering questions, and adds a shuffled `match_targets` list to matching and drag_drop questions.

After grading, `POST /api/quizzes/{quiz}/submit`, `GET /api/quizzes/{quiz}/attempts`, and `GET /api/quizzes/{quiz}/results` omit each question's `is_correct`, `points_earned`, and `explanation` when `show_correct_answers` is off, and omit `explanation` when `show_explanations` is off. When `allow_review` is off, submit and attempts omit all three and results returns `403`. Totals stay visible.

Completed, expired, and abandoned attempts all count toward a quiz's `max_attempts`. `POST /api/quizzes/{quiz}/start` returns `remaining_seconds` (null without a time limit), and the public site autosaves answers. Submissions are accepted up to 30 seconds after the deadline. After that, answers saved in time are graded, or the attempt is marked `timeout` when none were saved. Returning to an expired attempt returns `409` once and does not start a new one. The hourly quiz limit allows 10 successful starts per user and applies only to starting new attempts. An admin can reset attempts with `POST /api/quizzes/{quiz}/reset-attempts`.

Admins and the course's teacher can give one student extra attempts on top of `max_attempts` from the quiz's analytics tab. `GET /api/quizzes/{quiz}/attempt-allowances` lists, paginated, every user with attempts or an allowance on the quiz. `PUT /api/quizzes/{quiz}/attempt-allowances/{user}` sets `extra_attempts` from `0` to `100` for a listed user. Only the latest change (who and when) is stored. Lowering an allowance keeps attempts already taken and leaves an open attempt running; it only affects the next start. A reset keeps allowances. A signed-in non-manager gets `remaining_attempts` from `GET /api/quizzes/{quiz}`. When `max_attempts` is `0` or less, attempts are unlimited, allowances have no effect, and `remaining_attempts` is `null`.

## Catalog deletes

Deleting a course, singly or in bulk, returns `422` and names the blocking records when it has enrollments, purchases, payments, payment requests, or quiz attempts. A bulk delete removes none of the selected courses in that case. Archive such courses instead. Deleting an educational stage, school type, or educational path returns `422` when the delete would cascade to courses.

Deleting a quiz returns `422` when it has attempts, and deleting a lesson returns `422` when it has purchases or its quiz has attempts. Unpublish those instead. Lesson progress alone does not block a delete.

## Academic year, payments, and sessions

Admin sets the current academic year as `YYYY/YYYY`. Student catalog, enroll, and checkout fail closed if the year is missing. After the first stage and level are saved, students cannot change them until the next academic year is started. Admins can update a student's stage and level from user management.

Paid courses are one-time for the current academic year. Teachers choose `checkout_methods`: `manual`, `fawry`, or `both`. Default is `manual`. Checkout accepts EGP only. A course whose `currency_id` is not EGP is rejected. A missing course currency is treated as EGP.

Fawry keys live in the API `.env` and `config/fawry.php`:

- `FAWRY_MERCHANT_CODE`
- `FAWRY_SECURITY_KEY`
- `FAWRY_STAGING` (`true` uses `https://atfawry.fawrystaging.com`)
- `FAWRY_CALLBACK_URL=https://learnoncueapi.itqandev.com/api/payments/fawry/webhook`

Register the callback with Fawry. Access is granted only after Notification V2 signature verification and Get Payment Status V2 `PAID`. The old simulated purchase and refund endpoints are removed. Payment receipts use the student's language preference.

Student login keeps one live token, about 7 days. Teachers and admins keep multiple sessions. For every role, `POST /api/auth/refresh` revokes the token it replaces, a password change revokes all other tokens, and a password reset revokes every token. One student playback lock lasts about 120 seconds without a heartbeat. A student must start that lock and send the same `playback_session_id` before `GET /api/lessons/{lesson}/playback` issues a URL. Self-hosted stream URLs include the viewer id and, for students, the playback session id. Replacing the session invalidates the previous stream URL. Preview guests and staff playback stay available without a student lock. `POST /api/admin/users/{user}/reset-sessions` deletes any user's tokens and playback lock, and a later stream request for that signed URL returns `403` once no token remains.

Fawry checkout writes the local payment intent before calling the gateway. A timeout that cannot be reconciled leaves that merchant reference in place so a later status check or webhook can still match it. Manual approval and student cancel mark a Fawry payment canceled only after the gateway confirms the unpaid invoice is canceled. A later `PAID` result on a canceled, expired, or failed payment is stored as `paid_needs_review` and does not grant access automatically.

The public site lists a student's manual payment requests at `/payment-requests` and purchase history at `/purchases`. After a manual checkout the student is sent to `/payment-requests/{id}`. A reused transfer reference returns `409` with a translated message and never a database error.

An invoice counts as open only when `status` is `pending` and `open_slot` is `open`. `php artisan migrate` backfills pending payment requests, Fawry payments, and course purchases that still have a null `open_slot` from before that column existed, so catalog locks and `pending_payment_request` keep seeing those unpaid rows. That backfill is irreversible; restore from backup if it must be undone.

Named rate limits: checkout, payment refresh, Fawry webhook, login, and playback start. Numbers come from `config/http-rate-limits.php` and the matching `*_RATE_LIMIT_PER_MINUTE` env keys. Trusted proxies are enabled so limiter keys use the client IP.

Bulk year rollover, pending expiry, and Fawry cancel run on the queue. Set `QUEUE_CONNECTION=database` and `DB_QUEUE_RETRY_AFTER=120`.

## CORS

Production CORS is deny-by-default. Set `CORS_ALLOWED_ORIGINS` only when a browser client is not same-origin. The live public site needs `CORS_ALLOWED_ORIGINS=https://learnoncue.itqandev.com`.

`CORS_MAX_AGE` (default `3600`) is how long browsers may cache a preflight. Leave it at an hour or more so mutating calls from the dashboard do not pay a fresh OPTIONS round-trip every time. Set `0` only when debugging CORS.

## Public cache

Guest `GET` responses on the allowlisted public catalogue routes send `Cache-Control: public, s-maxage=60, stale-while-revalidate=30` when the status is `200` **and** the request URL itself carries `?locale=` matching the resolved locale. `HTTP_CACHE_S_MAXAGE` and `HTTP_CACHE_STALE_WHILE_REVALIDATE` override those values. The API still sends `Vary: X-Content-Locale` on those shareable responses, but Hostinger CDN keys on the URL and ignores that custom header, so locale must be in the query string. Header-only locale requests, missing records, authenticated requests, requests whose `?locale=` disagrees with `X-Content-Locale`, and requests with query keys outside `config/http-cache.php` stay `private, no-store`. A bare invalid `Authorization` header does not disable the public cache.

Saving or deleting currencies, currency settings, exchange rates, or site languages invalidates the cached public responses.

## Homepage content

The public homepage renders the sections from `GET /api/public/home`. Admins edit them in the dashboard homepage editor.

- Teachers section: `badge` and `subtitle` fill the small card on the portrait. `config.image_url` is drawn as a cut-out over a panel, so use an image with a transparent background.
- Hero, teachers and stages sections: `config.primary_button_route` (and `config.secondary_button_route` on the hero) sets the button target (a site path or an `http(s)` URL).
- Features section: `config.image_url` is optional artwork in the bottom corner beside the bar.
- Line breaks typed in the editor are kept on the public page.
- Header dropdowns come only from submenu items set on the dashboard Menus screen.

## Content locale

Presentation locale is independent of a course `language_code`. Clients send `?locale=` and may also send `X-Content-Locale`. When both are present, the query value wins. Listings return only records that have content in that locale. A public course or lesson show with no content in the requested locale returns `404`. Teacher `mine` lists and a student's enrolled courses stay visible after a language switch. The dashboard content-language control is separate from the interface language.

## Rate limits

Named limiters live in `config/http-rate-limits.php`.

| Limiter | Env | Default | Key |
|---|---|---|---|
| `auth` | `HTTP_RATE_LIMIT_AUTH_PER_MINUTE` | 5 | email + client IP, plus a separate IP cap, on login / register / forgot-password / reset-password |
| `auth` (per account) | `HTTP_RATE_LIMIT_AUTH_EMAIL_PER_MINUTE` | 10 | email across all client IPs on the same routes; keep it above the per-IP limit so one IP cannot lock an account out |
| `api` | `HTTP_RATE_LIMIT_API_PER_MINUTE` | 60 | authenticated reads, keyed by user id or guest IP |
| `public` | `HTTP_RATE_LIMIT_PUBLIC_PER_MINUTE` | 60 | client IP on public catalogue reads (courses, lessons, quizzes, settings, languages, home, etc.) |
| `writes` | `HTTP_RATE_LIMIT_WRITES_PER_MINUTE` | 30 | mutating API requests that are not auth, upload, or bulk |
| `uploads` | `HTTP_RATE_LIMIT_UPLOADS_PER_MINUTE` | 10 | media, lesson video, and user import uploads |
| `bulk` | `HTTP_RATE_LIMIT_BULK_PER_MINUTE` | 10 | bulk mutations |

Sanctum bearer tokens expire after `SANCTUM_EXPIRATION_MINUTES` (default **720**). Logout still revokes the current token immediately.

A exceeded limit returns `429` with `Retry-After`. Client IP is only correct when reverse proxies are listed in `TRUSTED_PROXIES` (comma-separated, or `*` when the API is reachable solely through that proxy). The API reads that value from `config/trusted-proxies.php` after configuration is loaded, including when `php artisan config:cache` has run. Rich HTML fields are sanitized on save. Escaped markup is not decoded back into live HTML.

List pages accept `per_page` from `{10, 15, 20, 30, 50, 100}` with a hard maximum of 100. Values above the max are clamped; other values fall back to the endpoint default.

## Agent and cloud setup

Agents follow `AGENTS.md` plus the committed `.cursor/rules` and `.cursor/skills` trees. Cloud Agents also read `.cursor/environment.json`, which installs PHP, Composer, and the frontend dependencies.

Production deploys use `.cursor/skills/learnoncue-deploy/SKILL.md`. Dump the live database only when the operator explicitly asks for a backup.

## Existing data

```bash
php artisan learnoncue:confirm-admin admin@example.com
```

This keeps the chosen admin, demotes other privileged accounts including leftover parent, school admin, moderator, and support roles to inactive students, maps legacy teacher and student roles, and leaves courses and enrollments in place.

Accounts use the roles `admin`, `teacher`, and `student`. Registration and user writes reject `school_id`. `php artisan migrate` maps leftover roles, then drops `users.school_id`, `content.school_id`, `school_translations`, and `schools`. Unknown roles abort that migration. The drop is irreversible; restore from backup if it must be undone. Production backup is taken only when the operator asks.

## Dashboard API

API validation and JSON `message` strings follow the `Accept-Language` request header. Supported locales are the directories under `backend/lang` that contain `messages.php` (`ar` and `en` today). Add a language by creating `backend/lang/{code}/messages.php` with the same keys. PHP language files are used because OPcache and `php artisan lang:cache` keep lookups in memory. The dashboard and public site keep UI copy in their JSON locale files and display the API `message` as returned. The dashboard sends its current interface language. Content localization keeps using `APP_LOCALE`.

Production must set `APP_DEBUG=false` so exception details, including SQL, never reach a browser.

School types, educational stages, levels, educational paths, subjects, courses, lessons, quizzes, and content store names and titles in translation tables. Writes send `translations.{locale}.{field}` and reject locale-suffixed fields such as `name_ar` and `title_en` with `422`. Reads return the requested content locale on `name` or `title`. Admin edit responses also include a `translations` map. Listings include a row only when that locale has a translation. Educational stages store `order` as `sort_order`. Invalid input returns `422` with an `errors` object.

Set `DASHBOARD_URL` in `backend/.env` to the public dashboard address, including `/dashboard`. Password reset emails link to `{DASHBOARD_URL}/reset-password`. When it is unset, the API falls back to `{APP_URL}/dashboard`. Delivery requires a configured mailer. `POST /api/auth/forgot-password` gives the same success response for unknown addresses and for repeats inside the 60-second resend window.

`GET /api/users`, `GET /api/courses`, and `GET /api/content` accept `sort_by` and `sort_order` (`asc` or `desc`). Unknown columns fall back to newest first.

- `GET /api/users` filters `status` by `active` or `inactive` (`is_active`) and `verified` or `unverified` (`email_verified_at`). `role` accepts a comma-separated list.
- `POST /api/users/{user}/deactivate` and `POST /api/users/{user}/activate` change account access. Deactivation revokes the user's tokens.
- `POST /api/users/{user}/send-password-reset` emails a reset link.
- `GET /api/users/export` returns CSV using the list filters in `filters[role]`, `filters[search]`, and `filters[status]`, or a list of `ids[]`.
- `POST /api/users/import` accepts a CSV `file` of up to 500 rows and 2 MB, plus `update_existing`. The response lists per-row `errors` as `{row, field, message, data}`.
- `GET /api/content` filters by `search`, `subject_id`, `educational_stage_id`, `status`, and `teaching_language`.
- `POST /api/courses/bulk-operations` accepts `action` (`publish`, `unpublish`, `archive`, `feature`, `unfeature`, `delete`) and up to 100 `course_ids`. Teachers can act only on their own courses, and only admins can feature courses.
- `GET /api/courses/{course}` includes `educational_paths`. An empty `duration_hours` is stored as `0`.
- `POST /api/content` and `PUT /api/content/{content}` require `translations`, `subject_id`, and `educational_stage_id`. The default locale title is required. `duration` is in seconds, and only admins can set `teacher_id`.
- `POST /api/subjects/bulk-operations` and `POST /api/subjects/delete-multiple` accept up to 500 distinct existing ids. Subjects with courses or content cannot be deleted.
- `POST /api/levels/delete-multiple` accepts up to 500 distinct existing ids. Levels with courses cannot be deleted.
- Media library routes require an admin or teacher. Teachers see and change only their own files and folders. `POST /api/media/upload` checks the file extension against the detected MIME type and sanitizes SVG files. Raster images are resized according to `MEDIA_QUEUE_IMAGE_PROCESSING`. Rejected files return `422` with `errors.file`. `POST /api/media/upload`, `PUT /api/media/{id}`, and `POST /api/media/move-to-folder` assign a destination folder only when the caller can manage it. `POST /api/media/bulk-delete` and `POST /api/media/move-to-folder` accept up to 100 distinct existing ids. If any file or destination folder is missing or not manageable by the caller, the request returns `404` and changes nothing. `GET /api/media/statistics` uses the same ownership scope.
- `GET /api/users` also filters by `approval_status` (`pending`, `approved`, `rejected`). `sort_by=pending` lists pending teachers first.
- `POST /api/users/{user}/reject-teacher` and `POST /api/payment-requests/{id}/reject` require `rejection_reason` (up to 500 characters). The student's payment `notes` are kept.
- `POST /api/users/bulk-review-teachers` accepts `action` (`approve` or `reject`), up to 100 `user_ids`, and `rejection_reason` when rejecting.
- `GET /api/payment-requests` filters by `status`, `search`, `date_from`, and `date_to` (`Y-m-d`), sorts by `created_at`, `amount`, `status`, or `pending`, and returns `currency_code` from the course or the default currency.
- `POST /api/payment-requests/bulk-review` accepts `action`, up to 100 `ids`, and `rejection_reason` when rejecting. Only pending requests are changed.
- `GET /api/essay-queue` lists completed quiz attempts that include essay questions. It filters by `status` (`ungraded` or `graded`), `search`, and `quiz_id`, and sorts oldest first by default. `POST /api/quiz-attempts/{attempt}/grade-essay` rejects scores above the question's points. Teachers open the same queue at `/dashboard/teacher/essay-grading`.
- `GET /api/quizzes/{quiz}/questions` returns every question in `order_index` order for a course manager, including when the quiz shuffles or samples a pool. Students still receive the attempt list. `PUT /api/quiz-questions/{question}` updates options in place when the payload includes their ids, so past attempts keep the same option ids.
- `GET /api/dashboard/admin-stats` includes `pending_teacher_approvals`, `pending_payment_requests`, `ungraded_essays`, `draft_courses`, and `media_storage_bytes`. With `period=7d`, `30d`, or `90d` it also returns `deltas`, `currency`, and daily `series.enrollments` and `series.revenue`. Revenue counts completed course purchases, plus approved payment requests that are not yet linked to a purchase. `GET /api/dashboard/queue-counts` returns only the four queue counts.
- `GET /api/languages?all=1` returns inactive languages and `courses_count` for admins. The default language cannot be deleted or deactivated; setting another language as default replaces it.

Set `VITE_PUBLIC_SITE_URL` in `frontend/.env` when the public site runs on a different origin from the dashboard. Course view links use it. When it is empty, production builds use the dashboard origin and local development uses `http://localhost:3000`. A production build ignores a localhost value. Students who sign in, register, or open any dashboard `/student` URL are sent to the public site's `/student` page, or `/student/progress` for the progress screen, with their session when both share a hostname. Teachers and admins who sign in or register on the public site are sent to `/dashboard` with the same `auth_token` cookie. The dashboard reads that cookie when localStorage has no session.

- `GET /api/dashboard/teacher-students` includes each student's `educational_stage` and current-year `enrollments` with course title, status, lesson counts, progress, and payment status. The teacher students page shows enrolment status, not email verification.
- `GET /api/dashboard/student-stats` is limited to the current academic year. `completed` is the sum of enrolment `lessons_completed`. `hours` is the planned duration of those completed published lessons, in hours, because elapsed study time is not recorded. `score` is the average percentage of the latest completed attempt on each quiz in those courses. Quizzes with no course are excluded. `GET /api/dashboard/student-progress` returns the same cards plus per-subject lesson and quiz figures for the public student progress page at `/student/progress`.
- `POST /api/lessons/{lesson}/progress` and `POST /api/lessons/{lesson}/complete` write `lesson_progress` and recompute the enrolment `lessons_completed`, `total_lessons`, and `progress_percentage`. Enrolled course payloads include those fields.
- Manual payment approval and Fawry grant dispatch `SendPaymentReceiptJob`. Production currently uses `MAIL_MAILER=log` and `QUEUE_CONNECTION=database` with no queue worker or `schedule:run` cron, so receipt mail is not delivered until those are configured.
- Teachers can upload a lesson video with `POST /api/lessons/{lesson}/video/start` and `POST /api/lessons/{lesson}/video/self-hosted`. Playback uses a signed URL that lasts 6 hours and is bound to the playback session. Pasted YouTube and Vimeo links still play as embeds.
- `POST /api/users/{user}/notify` queues email when `type` is `email` or `both`. In-app notifications are not stored. Delivery still depends on the mailer and a running queue worker.
- Course pages no longer advertise a completion certificate. Certificate settings are hidden until that feature exists.
- `GET /api/subjects?mine=1` limits a signed-in teacher to subjects they teach and adds `students_count` for their current-year enrollments.
- `GET /api/users/teachers/by-stage/{id}`, `GET /api/users/teachers/by-subject/{id}`, `GET /api/users/students/by-stage/{id}`, `GET /api/users/students/by-subject/{id}`, `GET /api/content/by-subject/{id}`, `GET /api/content/by-stage/{id}`, `GET /api/lessons/by-type/{type}`, and `GET /api/courses/by-instructor/{id}` are paginated. They accept `page` and `per_page` using the same limits as the other lists.
- Catalog taxonomy reads (`GET /api/subjects`, `GET /api/subjects/by-stage/{id}`, `GET /api/subjects/by-path/{id}`, `GET /api/levels`, `GET /api/levels/by-stage/{id}`, `GET /api/levels/by-number/{n}`, `GET /api/educational-paths`, `GET /api/educational-paths/by-stage/{id}`, `GET /api/educational-paths/by-level/{id}`, `GET /api/currencies`, `GET /api/currencies/frontend`, `GET /api/educational-stages`, `GET /api/educational-stages/by-school-type/{id}`, and `GET /api/school-types`) still return a JSON array. Each query is capped at `pagination.catalog_max` (500). `GET /api/levels/by-stage/{id}` is public so register and profile can load levels without signing in.
