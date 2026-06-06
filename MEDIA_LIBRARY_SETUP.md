# Media Library Setup Guide

## ✅ Completed Steps

### 1. Backend Configuration
- ✅ Installed `intervention/image` v3.11.4 via Composer
- ✅ Updated MediaService to use Intervention Image v3 API
- ✅ Created media.php configuration file
- ✅ Updated .htaccess with PHP upload limits
- ✅ Applied large.uploads middleware to upload route
- ✅ Set max file size to 100MB in backend

### 2. Frontend Implementation
- ✅ Created MediaLibraryView component
- ✅ Created MediaDetailModal component
- ✅ Added file validation (size, type, filename length)
- ✅ Added upload progress indicators
- ✅ Added error handling and user feedback
- ✅ Added multilingual support (English & Arabic)
- ✅ Added media library menu item in admin panel

### 3. Database
- ✅ Created media tables (media, media_folders, media_tags, media_usage)
- ✅ Migrations are ready and tested

## ⚠️ Remaining Steps

### 1. Fix PHP Upload Limits in XAMPP

The `.htaccess` file has been configured, but Apache may not apply it for `artisan serve`. Update XAMPP's `php.ini` directly:

#### Option A: Update php.ini (Recommended)
1. Open `E:\xampp\php\php.ini` (XAMPP Control Panel → Apache **Config** → **PHP (php.ini)**)
2. Find and update these lines:
   ```ini
   upload_max_filesize = 100M
   post_max_size = 100M
   max_execution_time = 300
   max_input_time = 300
   memory_limit = 256M
   ```
3. Save and **restart Apache**

#### Option B: Enable .htaccess Override
If you prefer using .htaccess, ensure Apache configuration allows it:

1. Open `E:\xampp\apache\conf\httpd.conf` (XAMPP Control Panel → Apache **Config** → **httpd.conf**)
2. Find the `<Directory>` section for your project
3. Change `AllowOverride None` to `AllowOverride All`
4. Save and **restart Apache**

### 2. Verify PHP Extensions

Run this command to verify required extensions:
```bash
cd backend
php -r "echo 'GD: ' . (extension_loaded('gd') ? 'installed' : 'not installed') . PHP_EOL;"
```

GD should be installed (already verified: ✅ GD installed)

### 3. Test File Upload

After fixing PHP limits:
1. Restart Apache in XAMPP Control Panel
2. Clear Laravel cache: `xampp-artisan.bat cache:clear` (from `backend/`)
3. Try uploading the 12.48 MB PDF file again

## 📋 Current Status

### What's Working:
- ✅ Files under 2MB upload successfully
- ✅ Validation messages display correctly in both languages
- ✅ Error handling shows specific messages
- ✅ Image processing with Intervention Image v3

### What Needs PHP Configuration:
- ⚠️ Files over 2MB (currently rejected due to PHP limits)
- ⚠️ Target: 100MB upload limit

## 🎯 Expected Behavior After Setup

Once PHP limits are increased:
- Upload files up to 100MB
- Automatic image resizing (thumbnail, medium, large sizes)
- Folder organization by year/month
- Sanitized and unique filenames
- Full media library management (search, filter, sort, bulk actions)

## 🔍 Current PHP Limits (From Logs)

```
upload_max_filesize: 2M  → needs to be 100M
post_max_size: 8M        → needs to be 100M
max_execution_time: 120  → OK (can be 300)
memory_limit: 128M       → OK (can be 256M)
```

## 📞 Support

If issues persist after updating PHP configuration:
1. Check Laravel logs: `backend/storage/logs/laravel.log`
2. Check Apache error logs in WAMP
3. Verify .htaccess is being read: `php -r "phpinfo();" | grep upload_max_filesize`

