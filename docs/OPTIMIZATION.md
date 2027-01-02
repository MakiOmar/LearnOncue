# LearnOnCue optimization backlog

Read this file before any optimization, hardening, correctness, or rules follow-up. Update it in the same change when a batch finishes.

Work one incomplete item at a time. Keep dashboard formulas and revenue math out of scope unless the user asks for them. Commit, push, or deploy only when asked.

Controller splits, Actions, and API Resources are in scope. Do them gradually, one controller slice per chat. Keep the `{ success, message, data }` envelope. Put Resources inside `data`; do not return a Resource as the HTTP body. Do not change route paths or JSON keys unless a later item says so.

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
- School types: Form Requests, write Actions, API Resource, and a policy. Public/admin payload keys stay the same. Create and update run in a transaction. Tests live in `SchoolTypeApiTest`.
- Levels: same Form Request, Action, and Resource pattern as school types. Public/admin payload keys stay the same. Create, update, and bulk delete run in a transaction. Tests live in `LevelApiTest`.
- Educational paths: same pattern. Public/admin payload keys stay the same. Create and update run in a transaction, including school-type and level pivots. Tests live in `EducationalPathApiTest`.
- Educational stages: same pattern. Public/admin payload keys stay the same. Create, update, and delete run in a transaction, including school-type pivots. Delete still removes related content, subjects, paths, and semesters. Tests live in `EducationalStageApiTest`.
- Subjects: same pattern, including bulk writes. Public/admin payload keys stay the same. Create, update, delete, and bulk writes run in a transaction, including level, stage, school-type, and path pivots. Tests live in `SubjectApiTest`.
- Currencies: same pattern for catalog writes. Public/admin payload keys stay the same. Create, update, and delete run in a transaction. Settings, conversion, and exchange-rate endpoints stay on the existing controller. Tests live in `CurrencyApiTest`.
- Quizzes: `QuizController` keeps CRUD, listing, stats, and force-publish. `QuizQuestionController` handles questions, options, take, and question reads. `QuizAttemptController` handles attempts, results, grading, export, and reset. Route paths stay the same.
- Lessons: `LessonController` keeps CRUD, listing, navigation, reorder, and force-publish. `LessonProgressController` handles progress, complete, and force-complete. Route paths stay the same. Tests live in `LessonProgressApiTest`.
- Courses: `CourseController` keeps catalog, CRUD, listing, stats, and bulk operations. `CourseEnrollmentController` handles enroll and enrolled users. `CourseForceActionController` handles force-enroll, force-publish, and force-feature. Route paths stay the same. Tests live in `CourseEnrollmentApiTest` and `CourseForceActionApiTest`.
- Users: `UserController` keeps CRUD, listing, account actions, and teacher-student reads. `UserTeacherReviewController` handles approve, reject, and bulk review. `UserBulkController` handles bulk operations, import, and export. Route paths stay the same. Tests live in `UserTeacherReviewApiTest` and `UserBulkApiTest`.
- API Resources for course, lesson, quiz, and user payloads. Current keys stay the same, including paginated list envelopes. Resources sit inside `data`. Tests live in `CourseApiTest`, `LessonApiTest`, `QuizApiTest`, and `UserApiTest`.
- Remaining store/update/upload actions validate through Form Requests. Translation rule helpers receive `TranslationWriteService` instead of resolving it with `app()`. Tests live in `FormRequestWriteValidationTest`.
- Audit follow-up: student quiz payloads hide every answer key and carry `match_targets`; catalog deletes refuse to cascade into courses, money, enrollments, or grades; unapproved teachers cannot publish lessons or quizzes; simulated payment routes removed. Tests live in `QuizAnswerKeyTest`, `CatalogDeleteGuardTest`, and `AuditFollowUpTest`.
- Quiz timing: server-reported remaining time, autosave, a submit grace period, and expired or abandoned attempts count toward `max_attempts`. Tests live in `QuizTimeLimitTest`.
- Quiz and lesson deletes refuse to remove quiz attempts or purchases. Tests live in `CatalogDeleteGuardTest`.
- User deletes refuse to remove content, money, or learning records unless the `delete_user_content` site setting is on. Tests live in `UserDeleteGuardTest`.
- API security fixes: quiz lessons stay in their course, unapproved teachers cannot publish content, token revocation covers every role, graded results follow quiz settings, self-hosted video paths are derived server-side, password reset hides account existence, and login has a per-account limit. Tests live in `ApiSecurityFixesTest`.

## Next

- No remaining Next items. Later still lists the shared rules library reinstall.

## Later

- Shared library copies live in `E:\xampp\htdocs\credocode`. Reinstall packs from that library, not from an old copy.

## Out of scope until asked

- Dashboard or revenue formula changes
- Push to `origin/main` or production deploy

## How a new chat should start

1. Read `AGENTS.md`, `.cursor/rules/project/learnoncue.mdc`, and this file.
2. Do the first incomplete **Next** item only.
3. Run `cd backend && php artisan test`. For UI contract changes, exercise the dashboard caller.
4. Mark the item done here and name the following item.
