# Media Library Management System - Setup Guide

A comprehensive WordPress-style media library management system for Laravel + Nuxt.js projects.

## Features

- 📁 **File Organization**: Automatic organization by year/month (WordPress-style)
- 🖼️ **Image Processing**: Automatic thumbnail generation (thumbnail, medium, large sizes)
- 📂 **Folder Management**: Create, organize, and manage media folders
- 🔍 **Search & Filter**: Search by name, filter by type, sort by various criteria
- 📊 **Bulk Operations**: Bulk delete, move to folders
- 📱 **Responsive UI**: Modern, responsive interface with grid/list views
- 🌐 **Multi-language**: i18n support (English & Arabic)
- 🔒 **Secure**: File validation, size limits, MIME type checking
- 📈 **Usage Tracking**: Track where media is used across the application

## Supported File Types

- **Images**: JPEG, PNG, GIF, WebP, SVG
- **Videos**: MP4, WebM, OGG, AVI, MOV, WMV
- **Audio**: MP3, WAV, OGG, M4A, AAC
- **Documents**: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT

## Prerequisites

- Laravel 10+ (Backend)
- Nuxt 3+ (Frontend)
- PHP 8.1+ with GD extension
- MySQL/PostgreSQL database
- Composer & NPM

## Quick Start

### 1. Backend Setup (Laravel)

#### Install Dependencies

```bash
cd backend
composer require intervention/image:^3.11
```

#### Run Migration

Copy the migration file from `backend/database/migrations/2025_10_19_000000_create_media_library_tables.php` to your project and run:

```bash
php artisan migrate
```

#### Copy Required Files

Copy these files from the reference project:

**Models:**
- `backend/app/Models/Media.php`
- `backend/app/Models/MediaFolder.php`
- `backend/app/Models/MediaTag.php`
- `backend/app/Models/MediaUsage.php`

**Services:**
- `backend/app/Services/MediaService.php`

**Controllers:**
- `backend/app/Http/Controllers/Api/MediaController.php`

**Middleware:**
- `backend/app/Http/Middleware/HandleLargeFileUploads.php`

**Configuration:**
- `backend/config/media.php`

**Traits:**
- `backend/app/Traits/ApiResponse.php` (if not already exists)

#### Register Middleware

In `backend/bootstrap/app.php`, add:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'large.uploads' => \App\Http\Middleware\HandleLargeFileUploads::class,
    ]);
})
```

#### Add API Routes

In `backend/routes/api.php`, inside your authenticated routes group:

```php
Route::prefix('media')->group(function () {
    Route::get('/', [MediaController::class, 'index']);
    Route::get('/{id}', [MediaController::class, 'show']);
    Route::get('/statistics', [MediaController::class, 'statistics']);
    Route::post('/upload', [MediaController::class, 'upload'])->middleware('large.uploads');
    Route::put('/{id}', [MediaController::class, 'update']);
    Route::delete('/{id}', [MediaController::class, 'destroy']);
    Route::post('/bulk-delete', [MediaController::class, 'bulkDelete']);
    Route::post('/move-to-folder', [MediaController::class, 'moveToFolder']);
    Route::get('/folders/list', [MediaController::class, 'getFolders']);
    Route::post('/folders', [MediaController::class, 'createFolder']);
    Route::put('/folders/{id}', [MediaController::class, 'updateFolder']);
    Route::delete('/folders/{id}', [MediaController::class, 'deleteFolder']);
});
```

#### Configure Storage

Ensure `public` disk is configured in `backend/config/filesystems.php`:

```php
'public' => [
    'driver' => 'local',
    'root' => storage_path('app/public'),
    'url' => env('APP_URL').'/storage',
    'visibility' => 'public',
],
```

Create storage link:

```bash
php artisan storage:link
```

#### Configure PHP Settings

**For XAMPP (Windows — this project):**
1. Open `E:\xampp\php\php.ini` via XAMPP Control Panel → Apache Config → PHP (php.ini)
2. Update these values:
   ```ini
   upload_max_filesize = 100M
   post_max_size = 100M
   max_execution_time = 300
   max_input_time = 300
   memory_limit = 256M
   ```
3. Restart Apache

**For Linux/Mac:**
Edit `/etc/php/8.x/apache2/php.ini`:
```ini
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

**For Nginx:**
Add to server block:
```nginx
client_max_body_size 100M;
```

#### Environment Variables

Add to `.env`:

```env
MEDIA_MAX_FILE_SIZE=104857600
MEDIA_DISK=public
MEDIA_PATH=media
MEDIA_GENERATE_THUMBNAILS=true
MEDIA_ORGANIZE_BY_DATE=true
MEDIA_SANITIZE_FILENAMES=true
MEDIA_UNIQUE_FILENAMES=true
```

### 2. Frontend Setup (Nuxt)

#### Add API Service Methods

In `frontend/src/services/api.ts`, add:

```typescript
export const mediaAPI = {
  getMedia: (params?: any) => api.get('/media', { params }),
  getMediaById: (id: number) => api.get(`/media/${id}`),
  uploadMedia: (formData: FormData) => {
    return api.post('/media/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      timeout: 60000,
    })
  },
  updateMedia: (id: number, data: any) => api.put(`/media/${id}`, data),
  deleteMedia: (id: number) => api.delete(`/media/${id}`),
  bulkDelete: (ids: number[]) => api.post('/media/bulk-delete', { ids }),
  getFolders: () => api.get('/media/folders/list'),
  createFolder: (data: any) => api.post('/media/folders', data),
  updateFolder: (id: number, data: any) => api.put(`/media/folders/${id}`, data),
  deleteFolder: (id: number) => api.delete(`/media/folders/${id}`),
  moveToFolder: (mediaIds: number[], folderId: number | null) => 
    api.post('/media/move-to-folder', { media_ids: mediaIds, folder_id: folderId }),
}
```

#### Copy Vue Components

Copy these components from the reference project:

- `frontend/src/views/admin/MediaLibraryView.vue` - Main media library view
- `frontend/src/components/MediaDetailModal.vue` - Media detail/edit modal
- `frontend/src/components/MediaLibraryPicker.vue` - Media picker component (optional)

#### Add Route

In your router or pages directory:

```vue
<!-- pages/admin/media-library.vue -->
<template>
  <MediaLibraryView />
</template>

<script setup>
import MediaLibraryView from '@/views/admin/MediaLibraryView.vue'
</script>
```

#### Add Translations

Add media translations to your i18n files. See `MEDIA_MANAGER_SETUP_GUIDE.md` for complete translation keys.

### 3. CORS Configuration

Ensure CORS allows file uploads in `backend/config/cors.php`:

```php
'paths' => ['api/*'],
'allowed_methods' => ['*'],
'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],
'allowed_headers' => ['*'],
'supports_credentials' => true,
```

## File Structure

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/MediaController.php
│   │   └── Middleware/HandleLargeFileUploads.php
│   ├── Models/
│   │   ├── Media.php
│   │   ├── MediaFolder.php
│   │   ├── MediaTag.php
│   │   └── MediaUsage.php
│   ├── Services/MediaService.php
│   └── Traits/ApiResponse.php
├── config/media.php
└── database/migrations/..._create_media_library_tables.php

frontend/
├── src/
│   ├── components/
│   │   ├── MediaDetailModal.vue
│   │   └── MediaLibraryPicker.vue
│   ├── services/api.ts
│   └── views/admin/MediaLibraryView.vue
```

## API Endpoints

### Media Operations

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/media` | List all media (with filters) |
| GET | `/api/media/{id}` | Get media by ID |
| POST | `/api/media/upload` | Upload new media |
| PUT | `/api/media/{id}` | Update media details |
| DELETE | `/api/media/{id}` | Delete media |
| POST | `/api/media/bulk-delete` | Bulk delete media |
| POST | `/api/media/move-to-folder` | Move media to folder |
| GET | `/api/media/statistics` | Get media statistics |

### Folder Operations

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/media/folders/list` | List all folders |
| POST | `/api/media/folders` | Create folder |
| PUT | `/api/media/folders/{id}` | Update folder |
| DELETE | `/api/media/folders/{id}` | Delete folder |

## Usage Examples

### Upload Media

```typescript
const formData = new FormData()
formData.append('file', file)
formData.append('title', 'My Image')
formData.append('folder_id', '1')

const response = await mediaAPI.uploadMedia(formData)
```

### Get Media List

```typescript
const media = await mediaAPI.getMedia({
  type: 'image',
  search: 'logo',
  sort_by: 'created_at',
  sort_order: 'desc',
  per_page: 20
})
```

### Create Folder

```typescript
const folder = await mediaAPI.createFolder({
  name: 'My Folder',
  parent_id: null,
  description: 'Folder description'
})
```

## Image Sizes

The system automatically generates these image sizes:

- **Thumbnail**: 150×150px (cropped)
- **Medium**: 300×300px
- **Medium Large**: 768px width
- **Large**: 1024×1024px
- **Full**: Original size

Access different sizes via model attributes:
- `$media->url` - Full size
- `$media->thumbnail_url` - Thumbnail
- `$media->medium_url` - Medium
- `$media->large_url` - Large

## Troubleshooting

### File Upload Fails (413 Error)

- Check PHP `upload_max_filesize` and `post_max_size`
- Check Nginx `client_max_body_size` or Apache `LimitRequestBody`
- Verify middleware is registered

### Images Not Displaying

- Run `php artisan storage:link`
- Check `APP_URL` in `.env`
- Verify storage disk is `public`
- Check file permissions on `storage/app/public`

### Image Processing Fails

- Verify GD extension: `php -m | grep -i gd`
- Check PHP memory limit
- Verify Intervention Image v3 is installed

### CORS Errors

- Verify CORS configuration
- Check `FRONTEND_URL` in `.env`
- Ensure credentials are enabled

## Testing

### Backend Test

```bash
curl -X POST http://your-api-url/api/media/upload \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "file=@/path/to/test-image.jpg"
```

### Frontend Test

1. Navigate to media library page
2. Upload a test image
3. Test search, filter, and sort
4. Test bulk operations
5. Test folder management

## Security Features

- ✅ File type validation (MIME type checking)
- ✅ File size limits (configurable)
- ✅ Filename sanitization
- ✅ Authentication required for uploads
- ✅ Authorization checks for operations
- ✅ SQL injection protection (Laravel Eloquent)
- ✅ XSS protection (Vue.js auto-escaping)

## Performance Optimizations

- Image processing is optimized with Intervention Image
- Thumbnails generated for quick loading
- Pagination implemented for large libraries
- Lazy loading for media grid
- Efficient database queries with eager loading

## Additional Resources

- [Intervention Image Documentation](https://image.intervention.io/v3)
- [Laravel Storage Documentation](https://laravel.com/docs/storage)
- [Nuxt 3 Documentation](https://nuxt.com/docs)

## Support

For detailed setup instructions, see `MEDIA_MANAGER_SETUP_GUIDE.md`.

For issues:
1. Check Laravel logs: `backend/storage/logs/laravel.log`
2. Check browser console for frontend errors
3. Verify all dependencies are installed
4. Ensure migrations have been run
5. Check file permissions

## License

This media library system is part of the LearnOnCue project.

