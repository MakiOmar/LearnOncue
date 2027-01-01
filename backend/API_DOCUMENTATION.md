# LearnOnCue API Documentation

## Base URL
```
http://localhost:8000/api
```

## Translations

Taxonomy, courses, lessons, quizzes, content, currencies, and site text are written with a `translations` object keyed by locale, for example `{ "translations": { "ar": { "name": "رياضيات" }, "en": { "name": "Mathematics" } } }`. Locale-suffixed fields such as `name_ar` and `title_en` return `422`. Reads return the requested locale on `name`, `title`, or `description`. Admin edit responses also include the full `translations` map. Listings omit records that have no translation in the requested locale.

Catalog taxonomy lists (`/subjects`, `/levels`, `/educational-paths`, `/educational-stages`, `/school-types`, `/currencies`, `/currencies/frontend`, and the related by-stage, by-path, by-level, by-number, and by-school-type reads) return a JSON array and are capped at `pagination.catalog_max` (500).

## Authentication
All protected endpoints require a Bearer token in the Authorization header:
```
Authorization: Bearer {your_token}
```

## Authentication Endpoints

### Register User
```
POST /register
```
**Body:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "student",
    "phone": "+201234567890"
}
```

### Login
```
POST /login
```
**Body:**
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

### Logout
```
POST /logout
```

### Get Profile
```
GET /profile
```

### Update Profile
```
PUT /profile
```

### Change Password
```
POST /change-password
```

### Forgot Password
```
POST /forgot-password
```

### Reset Password
```
POST /reset-password
```

## Educational Stages

### Get All Stages
```
GET /educational-stages
```

Returns a JSON array capped at `pagination.catalog_max`.

### Get Stage by ID
```
GET /educational-stages/{id}
```

### Get Stages by School Type
```
GET /educational-stages/by-school-type/{schoolTypeId}
```

### Create Stage (Admin Only)
```
POST /educational-stages
```

### Update Stage (Admin Only)
```
PUT /educational-stages/{id}
```

### Delete Stage (Admin Only)
```
DELETE /educational-stages/{id}
```

## Subjects

### Get All Subjects
```
GET /subjects
```

Returns a JSON array capped at `pagination.catalog_max`.

**Query Parameters:**
- `educational_stage_id` - Filter by educational stage
- `educational_path_id` - Filter by educational path (`path_id` or the subject path pivot)
- `teaching_language` - Filter by a related school type teaching language
- `mine` - When `1`, a signed-in teacher sees only subjects they teach

### Get Subject by ID
```
GET /subjects/{id}
```

### Get Subjects by Stage
```
GET /subjects/by-stage/{stageId}
```

Returns a JSON array capped at `pagination.catalog_max`.

### Get Subjects by Path
```
GET /subjects/by-path/{pathId}
```

Returns subjects whose `path_id` matches or that are linked through the subject path pivot.

### Create Subject (Admin/Teacher Only)
```
POST /subjects
```

### Update Subject (Admin/Teacher Only)
```
PUT /subjects/{id}
```

### Delete Subject (Admin/Teacher Only)
```
DELETE /subjects/{id}
```

## Content

### Get All Content
```
GET /content
```

**Query Parameters:**
- `subject_id` - Filter by subject
- `educational_stage_id` - Filter by educational stage
- `teaching_language` - Filter by teaching language
- `status` - Filter by status (draft, published, archived)
- `search` - Search the requested locale title
- `sort_by` / `sort_order` - Sort by status, duration, or created_at
- `locale` / `X-Content-Locale` - Content locale (`ar` or `en`)

### Search Content
```
GET /content/search?q={search_query}
```

### Get Content by ID
```
GET /content/{id}
```

### Get Content by Subject
```
GET /content/by-subject/{subjectId}
```

Paginated. Query: `page`, `per_page` (allowed values in `config/pagination.php`).

### Get Content by Stage
```
GET /content/by-stage/{stageId}
```

Paginated. Query: `page`, `per_page`.

### Create Content (Admin/Teacher Only)
```
POST /content
```

Required: `translations`, `subject_id`, `educational_stage_id`. The default locale `title` is required. Optional: `translations.{locale}.description`, `video_url`, `thumbnail_url`, `teaching_language`, `status`, `duration` (seconds), `education_type` (k12, university). Admins may set `teacher_id`. Locale-suffixed fields such as `title_ar` return `422`.

### Update Content (Admin/Teacher Only)
```
PUT /content/{id}
```

### Delete Content (Admin/Teacher Only)
```
DELETE /content/{id}
```

## User Management (Admin Only)

### Get All Users
```
GET /users
```

**Query Parameters:**
- `role` - Filter by role
- `educational_stage_id` - Filter by educational stage
- `subject_id` - Filter by subject

### Create User
```
POST /users
```

### Get User by ID
```
GET /users/{id}
```

### Update User
```
PUT /users/{id}
```

### Delete User
```
DELETE /users/{id}
```

### Get Teachers by Stage
```
GET /users/teachers/by-stage/{stageId}
```

Admin only. Paginated. Query: `page`, `per_page`, `sort_by`, `sort_order`.

### Get Teachers by Subject
```
GET /users/teachers/by-subject/{subjectId}
```

Admin only. Paginated. Query: `page`, `per_page`, `sort_by`, `sort_order`.

### Get Students by Stage
```
GET /users/students/by-stage/{stageId}
```

Admin only. Paginated. Query: `page`, `per_page`, `sort_by`, `sort_order`.

### Get Students by Subject
```
GET /users/students/by-subject/{subjectId}
```

Admin only. Paginated. Query: `page`, `per_page`, `sort_by`, `sort_order`.

## Dashboard

### Admin Statistics
```
GET /dashboard/admin-stats?period=30d
```

`period` is optional (`7d`, `30d`, `90d`) and adds `deltas` and daily `series` for enrollments and revenue.

### Queue Counts
```
GET /dashboard/queue-counts
```

### Teacher Statistics
```
GET /dashboard/teacher-stats
```

### Student Statistics
```
GET /dashboard/student-stats
```

### Content Statistics (Admin/Teacher Only)
```
GET /dashboard/content-stats
```

### User Statistics (Admin Only)
```
GET /dashboard/user-stats
```

## Response Format

All API responses follow this format:

### Success Response
```json
{
    "success": true,
    "message": "Operation completed successfully",
    "data": {
        // Response data
    }
}
```

### Error Response
```json
{
    "success": false,
    "message": "Error message",
    "errors": {
        // Validation errors (if any)
    }
}
```

## Status Codes

- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## Role-Based Access

- **Admin**: Full access to all endpoints
- **Teacher**: Can manage subjects and content, view statistics
- **Student**: Can view content, access student-specific features
- **Parent**: Limited access (can be extended as needed)

## Testing the API

You can test the API using tools like:
- Postman
- Insomnia
- curl
- Laravel Tinker

### Example curl commands:

```bash
# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'

# Get educational stages (with token)
curl -X GET http://localhost:8000/api/educational-stages \
  -H "Authorization: Bearer {your_token}"
```

## Quiz payloads and catalog deletes

Student quiz questions carry `match_targets` for matching and drag_drop questions and never include answers. Catalog deletes that would remove courses, money, enrollments, or grades return `422`. See `docs/CONFIGURATION.md` for details.
