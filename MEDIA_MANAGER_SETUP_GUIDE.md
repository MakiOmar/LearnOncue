# Media Manager Setup Guide for Laravel + Nuxt Projects

This guide provides step-by-step instructions for implementing the media manager system in a new Laravel + Nuxt project.

## Table of Contents

1. [Backend Setup (Laravel)](#backend-setup-laravel)
2. [Frontend Setup (Nuxt)](#frontend-setup-nuxt)
3. [Configuration](#configuration)
4. [Testing](#testing)
5. [Troubleshooting](#troubleshooting)

---

## Backend Setup (Laravel)

### Step 1: Install Required Dependencies

```bash
cd backend
composer require intervention/image:^3.11
```

### Step 2: Create Database Migration

Create a new migration file:

```bash
php artisan make:migration create_media_library_tables
```

Copy the migration content from `backend/database/migrations/2025_10_19_000000_create_media_library_tables.php` and run:

```bash
php artisan migrate
```

### Step 3: Create Models

Create the following model files:

#### `backend/app/Models/Media.php`
Copy from `backend/app/Models/Media.php` in the reference project.

#### `backend/app/Models/MediaFolder.php`
Copy from `backend/app/Models/MediaFolder.php` in the reference project.

#### `backend/app/Models/MediaTag.php`
Copy from `backend/app/Models/MediaTag.php` in the reference project.

#### `backend/app/Models/MediaUsage.php`
Copy from `backend/app/Models/MediaUsage.php` in the reference project.

### Step 4: Create Media Service

Create `backend/app/Services/MediaService.php` and copy the content from the reference project.

### Step 5: Create Media Controller

Create `backend/app/Http/Controllers/Api/MediaController.php` and copy the content from the reference project.

**Note:** Ensure your controller uses the `ApiResponse` trait. If you don't have it, create `backend/app/Traits/ApiResponse.php` and copy from the reference project.

### Step 6: Create Middleware for Large File Uploads

Create `backend/app/Http/Middleware/HandleLargeFileUploads.php` and copy the content from the reference project.

Register the middleware in `backend/bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'large.uploads' => \App\Http\Middleware\HandleLargeFileUploads::class,
    ]);
})
```

### Step 7: Create Configuration File

Create `backend/config/media.php` and copy the content from the reference project.

### Step 8: Add API Routes

In `backend/routes/api.php`, add the media routes inside your authenticated API group:

```php
Route::prefix('media')->group(function () {
    // List and search media
    Route::get('/', [MediaController::class, 'index']);
    Route::get('/{id}', [MediaController::class, 'show']);
    Route::get('/statistics', [MediaController::class, 'statistics']);
    
    // Upload media
    Route::post('/upload', [MediaController::class, 'upload'])->middleware('large.uploads');
    
    // Update media
    Route::put('/{id}', [MediaController::class, 'update']);
    Route::delete('/{id}', [MediaController::class, 'destroy']);
    
    // Bulk operations
    Route::post('/bulk-delete', [MediaController::class, 'bulkDelete']);
    Route::post('/move-to-folder', [MediaController::class, 'moveToFolder']);
    
    // Folders
    Route::get('/folders/list', [MediaController::class, 'getFolders']);
    Route::post('/folders', [MediaController::class, 'createFolder']);
    Route::put('/folders/{id}', [MediaController::class, 'updateFolder']);
    Route::delete('/folders/{id}', [MediaController::class, 'deleteFolder']);
});
```

### Step 9: Configure Storage

Ensure your `backend/config/filesystems.php` has the `public` disk configured:

```php
'public' => [
    'driver' => 'local',
    'root' => storage_path('app/public'),
    'url' => env('APP_URL').'/storage',
    'visibility' => 'public',
    'throw' => false,
],
```

Create the storage link (use XAMPP PHP on this project — see **Local development (XAMPP)** below):

```bash
xampp-artisan.bat storage:link
```

### Step 10: Configure PHP Settings

#### For XAMPP (Windows — this project):

1. Open `E:\xampp\php\php.ini` in a text editor (XAMPP Control Panel → Apache **Config** → **PHP (php.ini)**)
2. Update these values:
   ```ini
   upload_max_filesize = 100M
   post_max_size = 100M
   max_execution_time = 300
   max_input_time = 300
   memory_limit = 256M
   ```
3. Restart Apache from the XAMPP Control Panel

> **Important:** If `php` in your terminal still resolves to an old WAMP install (`D:\wamp64\...`), always use `backend\xampp-artisan.bat` and `backend\xampp-serve.bat` so Laravel runs with `E:\xampp\php\php.exe` and writes files under `E:\xampp\htdocs\learnoncue`.

#### For Linux/Mac:

Edit `/etc/php/8.x/apache2/php.ini` or `/etc/php/8.x/fpm/php.ini`:

```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

Restart your web server.

#### For Nginx:

Add to your server block:

```nginx
client_max_body_size 100M;
```

---

## Frontend Setup (Nuxt)

### Step 1: Add API Service Methods

In your API service file (e.g., `frontend/src/services/api.ts`), add the media API methods:

```typescript
// Media Library API
export const mediaAPI = {
  getMedia: (params?: any) => api.get('/media', { params }),
  getMediaById: (id: number) => api.get(`/media/${id}`),
  uploadMedia: (formData: FormData) => {
    return api.post('/media/upload', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
      timeout: 60000, // 60 seconds for file uploads
    })
  },
  updateMedia: (id: number, data: any) => api.put(`/media/${id}`, data),
  deleteMedia: (id: number) => api.delete(`/media/${id}`),
  bulkDelete: (ids: number[]) => api.post('/media/bulk-delete', { ids }),
  searchMedia: (params: any) => api.get('/media/search', { params }),
  getFolders: () => api.get('/media/folders/list'),
  createFolder: (data: any) => api.post('/media/folders', data),
  updateFolder: (id: number, data: any) => api.put(`/media/folders/${id}`, data),
  deleteFolder: (id: number) => api.delete(`/media/folders/${id}`),
  moveToFolder: (mediaIds: number[], folderId: number | null) => 
    api.post('/media/move-to-folder', { media_ids: mediaIds, folder_id: folderId }),
}
```

### Step 2: Create Media Library View Component

Create `frontend/src/views/admin/MediaLibraryView.vue` and copy the content from the reference project.

### Step 3: Create Media Detail Modal Component

Create `frontend/src/components/MediaDetailModal.vue` and copy the content from the reference project.

### Step 4: Create Media Library Picker Component (Optional)

If you need a media picker component, create `frontend/src/components/MediaLibraryPicker.vue` and copy from the reference project.

### Step 5: Add Route (if using Nuxt Pages)

If you're using Nuxt pages router, create `frontend/pages/admin/media-library.vue`:

```vue
<template>
  <MediaLibraryView />
</template>

<script setup>
import MediaLibraryView from '@/views/admin/MediaLibraryView.vue'
</script>
```

### Step 6: Add Translations (i18n)

Add media-related translations to your i18n files. Example for English (`locales/en.json`):

```json
{
  "media": {
    "media_library": "Media Library",
    "upload_new": "Upload New",
    "search_media": "Search media...",
    "all_media": "All Media",
    "images": "Images",
    "videos": "Videos",
    "audio": "Audio",
    "documents": "Documents",
    "uploading": "Uploading...",
    "upload_success": "File uploaded successfully",
    "upload_failed": "Upload failed",
    "delete_confirm": "Are you sure you want to delete this media?",
    "delete_multiple_confirm": "Are you sure you want to delete {count} media files?",
    "media_deleted": "Media deleted successfully",
    "selected_items": "{count} selected",
    "delete_selected": "Delete Selected",
    "edit_media": "Edit Media",
    "delete_media": "Delete Media",
    "file_name": "File Name",
    "file_type": "File Type",
    "file_size": "File Size",
    "uploaded_on": "Uploaded On",
    "no_media_uploaded": "No media uploaded yet",
    "upload_first_file": "Upload your first file to get started",
    "upload_files": "Upload Files",
    "retry": "Retry",
    "sort_newest": "Newest First",
    "sort_oldest": "Oldest First",
    "sort_name": "Name (A-Z)",
    "sort_name_desc": "Name (Z-A)",
    "sort_size": "Size (Largest)",
    "sort_size_asc": "Size (Smallest)",
    "validation": {
      "max_file_size": "Max file size: 100MB",
      "max_files_per_upload": "Max files per upload: 10",
      "file_too_large": "File '{name}' is too large ({size}). Maximum size is {maxSize}.",
      "invalid_file_type": "File '{name}' has an invalid type ({type}).",
      "filename_too_long": "Filename '{name}' is too long. Maximum length is 255 characters.",
      "php_limit_error": "File '{name}' ({size}) exceeds PHP upload limit. Please contact administrator.",
      "network_error": "Network error. Please check your connection and try again."
    }
  }
}
```

---

## Configuration

### Environment Variables

Add to your `.env` file:

```env
MEDIA_MAX_FILE_SIZE=104857600
MEDIA_DISK=public
MEDIA_PATH=media
MEDIA_GENERATE_THUMBNAILS=true
MEDIA_ORGANIZE_BY_DATE=true
MEDIA_SANITIZE_FILENAMES=true
MEDIA_UNIQUE_FILENAMES=true
```

### CORS Configuration

Ensure your CORS configuration allows file uploads. In `backend/config/cors.php`:

```php
'paths' => ['api/*', 'sanctum/csrf-cookie'],
'allowed_methods' => ['*'],
'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],
'allowed_origins_patterns' => [],
'allowed_headers' => ['*'],
'exposed_headers' => [],
'max_age' => 0,
'supports_credentials' => true,
```

---

## Testing

### Backend Testing

1. **Test Upload Endpoint:**
   ```bash
   curl -X POST http://your-api-url/api/media/upload \
     -H "Authorization: Bearer YOUR_TOKEN" \
     -F "file=@/path/to/test-image.jpg"
   ```

2. **Test List Endpoint:**
   ```bash
   curl -X GET http://your-api-url/api/media \
     -H "Authorization: Bearer YOUR_TOKEN"
   ```

### Frontend Testing

1. Navigate to the media library page
2. Try uploading a small image (< 2MB)
3. Try uploading a larger file (test PHP limits)
4. Test search, filter, and sort functionality
5. Test bulk delete
6. Test folder creation and management

---

## Troubleshooting

### Issue: File upload fails with 413 error

**Solution:**
- Check PHP `upload_max_filesize` and `post_max_size` settings
- Check Nginx `client_max_body_size` if using Nginx
- Check Apache `LimitRequestBody` if using Apache
- Verify middleware is registered correctly

### Issue: Images not displaying

**Solution:**
- Ensure `php artisan storage:link` has been run
- Check `APP_URL` in `.env` matches your frontend URL
- Verify storage disk is set to `public`
- Check file permissions on `storage/app/public`

### Issue: Image processing fails

**Solution:**
- Verify GD or Imagick extension is installed: `php -m | grep -i gd`
- Check PHP memory limit is sufficient
- Verify Intervention Image v3 is installed correctly

### Issue: CORS errors

**Solution:**
- Verify CORS configuration in `config/cors.php`
- Check `FRONTEND_URL` in `.env`
- Ensure credentials are enabled if using cookies

### Issue: Route not found

**Solution:**
- Verify routes are inside authenticated middleware group
- Check route prefix matches API calls
- Run `php artisan route:list` to verify routes are registered

---

## File Structure Summary

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       └── MediaController.php
│   │   └── Middleware/
│   │       └── HandleLargeFileUploads.php
│   ├── Models/
│   │   ├── Media.php
│   │   ├── MediaFolder.php
│   │   ├── MediaTag.php
│   │   └── MediaUsage.php
│   ├── Services/
│   │   └── MediaService.php
│   └── Traits/
│       └── ApiResponse.php
├── config/
│   └── media.php
├── database/
│   └── migrations/
│       └── YYYY_MM_DD_create_media_library_tables.php
└── routes/
    └── api.php

frontend/
├── src/
│   ├── components/
│   │   ├── MediaDetailModal.vue
│   │   └── MediaLibraryPicker.vue (optional)
│   ├── services/
│   │   └── api.ts
│   └── views/
│       └── admin/
│           └── MediaLibraryView.vue
└── locales/
    └── en.json (translations)
```

---

## Additional Notes

1. **WordPress-style Organization:** Files are organized by year/month (e.g., `uploads/2024/12/`)

2. **Image Sizes:** The system automatically generates multiple image sizes:
   - Thumbnail: 150x150 (cropped)
   - Medium: 300x300
   - Medium Large: 768px width
   - Large: 1024x1024
   - Full: Original size

3. **File Types Supported:**
   - Images: JPEG, PNG, GIF, WebP, SVG
   - Videos: MP4, WebM, OGG, AVI, MOV, WMV
   - Audio: MP3, WAV, OGG, M4A, AAC
   - Documents: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT

4. **Security:**
   - Files are validated by MIME type
   - Filenames are sanitized
   - File sizes are limited
   - Uploads require authentication

5. **Performance:**
   - Images are processed asynchronously
   - Thumbnails are generated for quick loading
   - Pagination is implemented for large libraries

---

## Support

If you encounter issues not covered in this guide:

1. Check Laravel logs: `backend/storage/logs/laravel.log`
2. Check browser console for frontend errors
3. Verify all dependencies are installed correctly
4. Ensure database migrations have been run
5. Check file permissions on storage directories


