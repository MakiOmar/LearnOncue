# Featured images (courses and subjects)

Product decisions locked **29 Dec 2026** after PR #28.

## Courses

| Field | Role |
|-------|------|
| `thumbnail` | Primary featured image. Public cards and course hero use this. Upload **16:9** when possible; the site crops with `object-cover`. |
| `cover_image` | Stored and editable in the dashboard **for future use** (e.g. wide banner on the course detail page). **Not rendered** on the public site yet. |
| `thumbnail_alt` | Optional accessibility text; falls back to the localized course title on the site. |

Images are **optional**. Existing rows without images keep saving. Broken or missing URLs on the public site fall back to `/placeholder-course.svg`.

Pick assets from the media library (`POST /api/media/upload`). URLs must be `http` or `https`. Ensure `php artisan storage:link` exists on the API host so `/storage/...` files are reachable.

## Subjects

| Field | Role |
|-------|------|
| `thumbnail` | Optional; set in **Dashboard → Subjects** only. |
| `thumbnail_alt` | Optional; same pattern as courses. |

Subject images are **not shown** on the public catalog yet. When a surface is added (filter chips, course detail chip, or a subjects page), reuse the course placeholder until subject-specific art exists.

## Deploy note

After API migrations that add payload fields, deploy API before rebuilding the public site. Edge cache TTL (~60s) can delay new fields appearing on cached JSON responses.