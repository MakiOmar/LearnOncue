# LearnOnCue optimization backlog

Read this file before any optimization, hardening, correctness, or rules follow-up. Update it in the same change when a batch finishes.

Work one incomplete item at a time. Keep dashboard formulas, revenue math, and controller splits out of scope unless the user asks for them. Commit, push, or deploy only when asked.

## Done

- Rules: `laravel/controller-integrity.mdc`, query/cache/locale/queue globs, admin view attachments, rate limits on routes and controllers.
- Unused `/api/admin/*` leftovers removed; live bulk-id caps and transaction/sort defects on remaining endpoints.
- Media library: admin/teacher only; teachers limited to their own files and folders; bulk delete and move capped; statistics scoped.
- Growing list reads are paginated: user by-stage/by-subject, content by-subject/by-stage, lessons by-type, courses by-instructor. Query-count tests live in `BoundedListReadsTest`. Content translations are eager-loaded once per page. `content/by-subject` and `content/by-stage` are registered before `content/{content}`.
- Follow-up chats read this file via `AGENTS.md` and `.cursor/rules/project/learnoncue.mdc`.
- Rule attachments: `docs-sync.mdc` and `public-endpoints.mdc` load on the files this repo edits. Backend bulk checks live in `controller-integrity.mdc`.
- Raster image resizing is queued: `ProcessMediaImageJob`, `media.queue_image_processing` / `MEDIA_QUEUE_IMAGE_PROCESSING`. Sync queues still finish before the upload response. Tests live in `CourseContentMediaTest`.
- Media `update()` folder ownership: a destination folder must follow the same manage check as `move-to-folder`. Missing or unmanaged folders return `404` and leave the file unchanged. Tests live in `CourseContentMediaTest`.
- Taxonomy catalog lists stay arrays and are capped at `pagination.catalog_max` (500): subjects, levels, educational paths, currencies, educational stages, and school types, including by-stage and related filters. Register/profile callers still receive an array. `GET /api/levels/by-stage/{id}` stays on the public route so a later authenticated duplicate cannot hide it. Tests live in `BoundedListReadsTest`.
- Media `upload()` folder ownership: a destination folder must follow the same manage check as `move-to-folder`. Missing or unmanaged folders return `404` and store nothing. Tests live in `CourseContentMediaTest`.
- Query-count coverage on other list endpoints: public course/teacher/language lists, admin index and queue lists, teacher and student lists, nested course lessons/quizzes, and `GET /api/homepage-sections`. Homepage section records are loaded once per request instead of once per selected id. Tests live in `BoundedListReadsTest`.

## Next

None. The remaining note under Later is about reinstalling shared library packs.

## Later

- Shared library copies live in `E:\xampp\htdocs\credocode`. Reinstall packs from that library, not from an old copy.

## Out of scope until asked

- Dashboard or revenue formula changes
- Controller splits, Actions, API Resources
- Push to `origin/main` or production deploy

## How a new chat should start

1. Read `AGENTS.md`, `.cursor/rules/project/learnoncue.mdc`, and this file.
2. Do the first incomplete **Next** item only.
3. Run `cd backend && php artisan test`. For UI contract changes, exercise the dashboard caller.
4. Mark the item done here and name the following item.
