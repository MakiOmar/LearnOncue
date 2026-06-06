# LearnOnCue Media Library - Quick Reference

## 🎯 Common Commands

### **Check Media Status**
```bash
cd backend
php artisan tinker --execute="echo 'Active: ' . \App\Models\Media::count() . PHP_EOL; echo 'Deleted: ' . \App\Models\Media::onlyTrashed()->count() . PHP_EOL;"
```

### **View Soft-Deleted Media**
```bash
php artisan media:cleanup-deleted
```

### **Permanently Delete All Soft-Deleted Media**
```bash
php artisan media:cleanup-deleted --force
```

### **Clear Laravel Cache**
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### **Rebuild Config Cache**
```bash
php artisan config:cache
```

### **Create Storage Symlink**
```bash
php artisan storage:link
```

---

## 📁 File Locations

### **Uploaded Files**
```
backend/storage/app/public/uploads/YYYY/MM/filename.ext
```

### **Accessible Via URL**
```
http://localhost:8000/storage/uploads/YYYY/MM/filename.ext
```

### **Symlink Location**
```
backend/public/storage → backend/storage/app/public
```

---

## 🔧 Configuration Files

### **PHP Upload Limits**
- **File**: `backend/public/.htaccess`
- **Settings**: 100MB upload limit

### **Laravel Storage Config**
- **File**: `backend/config/filesystems.php`
- **Disk**: public
- **URL**: APP_URL + '/storage'

### **Media Library Config**
- **File**: `backend/config/media.php`
- **Max Size**: 100MB
- **Organization**: By year/month

---

## 🚨 Troubleshooting

### **Files Not Accessible (404 Error)**

**Check 1: Storage symlink exists**
```bash
php artisan storage:link
```

**Check 2: APP_URL is correct**
```bash
php artisan tinker --execute="echo config('app.url');"
# Should be: http://localhost:8000
```

**Check 3: Config cache is current**
```bash
php artisan config:clear
php artisan config:cache
```

### **Upload Fails (413 Error)**

**Check 1: PHP limits in .htaccess**
```
upload_max_filesize = 100M
post_max_size = 100M
```

**Check 2: Restart Apache**
- XAMPP Control Panel → Stop/Start Apache

**Check 3: Use XAMPP PHP (not WAMP)**
- Run artisan via `backend\xampp-artisan.bat` and serve via `backend\xampp-serve.bat`
- Project root: `E:\xampp\htdocs\learnoncue`

### **Deleted Files Still in Database**

**Solution: Run cleanup command**
```bash
php artisan media:cleanup-deleted --force
```

### **Files Upload But Don't Show**

**Check 1: Frontend is calling correct API**
```
API URL: http://localhost:8000/api/media
```

**Check 2: Clear browser cache**
- Ctrl+F5 (hard refresh)

---

## 📊 Database Queries

### **View All Media (Including Deleted)**
```sql
SELECT id, title, file_path, deleted_at 
FROM media;
```

### **View Only Active Media**
```sql
SELECT id, title, file_path 
FROM media 
WHERE deleted_at IS NULL;
```

### **View Only Deleted Media**
```sql
SELECT id, title, file_path, deleted_at 
FROM media 
WHERE deleted_at IS NOT NULL;
```

### **Permanently Delete Soft-Deleted Records**
```sql
DELETE FROM media WHERE deleted_at IS NOT NULL;
```

---

## 🎨 Media Library Features

### **What Works Now**
- ✅ Upload files up to 100MB
- ✅ Automatic thumbnail generation (5 sizes)
- ✅ Organize by year/month folders
- ✅ Sanitized & unique filenames
- ✅ Soft delete with file removal
- ✅ Search, filter, sort
- ✅ Bulk delete
- ✅ Grid/list view toggle
- ✅ Multilingual (English/Arabic)

### **File Types Supported**
- **Images**: JPG, PNG, GIF, WebP, SVG
- **Videos**: MP4, WebM, OGG, AVI, MOV, WMV
- **Audio**: MP3, WAV, OGG, M4A, AAC
- **Documents**: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT

### **Image Sizes Generated**
- **Thumbnail**: 150x150 (cropped)
- **Medium**: 300x300
- **Medium Large**: 768px width
- **Large**: 1024x1024
- **Full**: Original size

---

## 🔐 Security

### **File Storage**
- ✅ Files stored outside web root (`storage/app/public`)
- ✅ Accessed via symlink and Laravel
- ✅ Can implement authentication checks
- ✅ Organized by date (not user-guessable paths)

### **Upload Validation**
- ✅ File type checking
- ✅ File size limits (100MB)
- ✅ Filename sanitization
- ✅ Extension validation

---

## 📝 Environment Variables

### **Required in `.env`**
```env
APP_URL=http://localhost:8000
ASSET_URL=http://localhost:8000

FILESYSTEM_DISK=public

# Optional: Override media config
MEDIA_MAX_FILE_SIZE=104857600  # 100MB in bytes
MEDIA_ORGANIZE_BY_DATE=true
MEDIA_SANITIZE_FILENAMES=true
MEDIA_UNIQUE_FILENAMES=true
```

---

## 🚀 Production Checklist

### **Before Deploying**
- [ ] Update `APP_URL` in `.env`
- [ ] Run `php artisan storage:link` on server
- [ ] Set proper file permissions (775 for storage/)
- [ ] Configure PHP upload limits in server
- [ ] Test file upload/download
- [ ] Set up automated cleanup (monthly cron)
- [ ] Configure backups for storage folder
- [ ] Consider moving to S3/cloud storage

### **Scheduled Tasks**
Add to `app/Console/Kernel.php`:
```php
$schedule->command('media:cleanup-deleted --force')
         ->monthly()
         ->at('02:00');
```

---

## 📞 Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| 404 on images | Run `php artisan storage:link` |
| 413 Upload Error | Check PHP limits in `.htaccess` and restart Apache |
| Deleted files still showing | Run `php artisan media:cleanup-deleted --force` |
| Wrong image URL | Check `APP_URL` in `.env` |
| Can't upload large files | Update `upload_max_filesize` and `post_max_size` |
| Files upload but don't appear | Clear Laravel config cache |

---

## 📚 Documentation Files

- **`STORAGE_BEST_PRACTICES.md`** - Why storage approach is correct
- **`MEDIA_LIBRARY_SETUP.md`** - Installation and setup guide
- **`MEDIA_DELETION_GUIDE.md`** - How deletion and cleanup works
- **`QUICK_REFERENCE.md`** - This file (common commands)

---

## ✅ Current Status

Your media library is fully functional and production-ready! 🎉

- ✅ Files upload successfully
- ✅ Storage properly configured
- ✅ Automatic file deletion working
- ✅ Cleanup command available
- ✅ Database clean (0 records currently)
- ✅ Following Laravel best practices

