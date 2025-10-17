# Media Deletion Guide

## 🗑️ **How Media Deletion Works**

### **Soft Delete (Default Behavior)**

When you delete a media item from the frontend or API:

1. **Database Record**: Marked as deleted (`deleted_at` timestamp is set)
2. **Files**: Automatically removed from storage (main file + all thumbnails)
3. **Recovery**: Record stays in database for audit/recovery purposes
4. **Frontend**: Deleted items don't show up in media library

### **Why Soft Delete?**

✅ **Audit Trail** - Keep track of who deleted what and when
✅ **Recovery** - Can restore accidentally deleted items
✅ **Data Integrity** - Maintains referential integrity
✅ **Compliance** - Some regulations require deletion logs

---

## 🔄 **What Happens When You Delete Media**

### **Automatic File Deletion (NEW!)**

The Media model now has a `boot()` method that automatically:

```php
static::deleting(function ($media) {
    // 1. Delete all image sizes (thumbnail, medium, large, etc.)
    foreach ($media->sizes as $size => $path) {
        Storage::disk($media->disk)->delete($path);
    }
    
    // 2. Delete main file
    Storage::disk($media->disk)->delete($media->file_path);
    
    // 3. Delete thumbnail if separate
    Storage::disk($media->disk)->delete($media->thumbnail_path);
});
```

### **Files Deleted:**
- ✅ Original uploaded file
- ✅ Thumbnail (150x150)
- ✅ Medium (300x300)
- ✅ Medium Large (768px)
- ✅ Large (1024x1024)
- ✅ Separate thumbnail file (if exists)

---

## 🛠️ **Cleanup Command**

### **View Soft-Deleted Media**

```bash
php artisan media:cleanup-deleted
```

**Output:**
```
Found 1 soft-deleted media items.
Run with --force flag to permanently delete files.
+----+-------+------------+---------------------+
| ID | Title | File Path  | Deleted At          |
+----+-------+------------+---------------------+
| 2  | ...   | ...        | 2025-10-17 15:23:52 |
+----+-------+------------+---------------------+
```

### **Permanently Delete**

```bash
php artisan media:cleanup-deleted --force
```

**This will:**
1. Find all soft-deleted media
2. Delete any remaining files from storage
3. Permanently remove records from database (`forceDelete()`)

**Output:**
```
Found 1 soft-deleted media items.
Deleted size 'thumbnail': uploads/2025/10/file-thumbnail.png
Deleted size 'medium': uploads/2025/10/file-medium.png
Deleted size 'large': uploads/2025/10/file-large.png
Deleted main file: uploads/2025/10/file.png
✓ Permanently deleted media #2: filename.png

Successfully deleted 1 media items and their files.
```

---

## 📊 **Database Behavior**

### **Soft Delete Queries (Automatic)**

**Normal queries exclude soft-deleted:**
```php
Media::all()  // Only non-deleted
Media::where('type', 'image')->get()  // Only non-deleted images
```

**Include soft-deleted:**
```php
Media::withTrashed()->get()  // All records including deleted
```

**Only soft-deleted:**
```php
Media::onlyTrashed()->get()  // Only deleted records
```

**Restore deleted:**
```php
$media = Media::withTrashed()->find($id);
$media->restore();  // Undelete record (but files are gone!)
```

---

## ⚠️ **Important Notes**

### **Files Are Deleted Immediately**

When you soft-delete a media item:
- ❌ **Files are deleted immediately** from storage
- ✅ **Database record is kept** for 30 days (configurable)
- ❌ **Cannot recover files** - only the database record

### **Why This Design?**

1. **Storage Cost** - No point keeping files if they're deleted
2. **Security** - Deleted files should not be accessible
3. **Cleanup** - Prevents orphaned files
4. **GDPR Compliance** - File data is removed immediately

### **To Fully Restore:**

You **cannot** restore deleted media files because they're permanently removed. You can only:
- See that the record existed (audit trail)
- Know who uploaded it and when
- Know when it was deleted

---

## 🔐 **Best Practices**

### **For Production:**

1. **Regular Cleanup** - Run cleanup command monthly:
   ```bash
   php artisan media:cleanup-deleted --force
   ```

2. **Scheduled Task** - Add to `app/Console/Kernel.php`:
   ```php
   $schedule->command('media:cleanup-deleted --force')
            ->monthly()
            ->at('02:00');
   ```

3. **Backup Before Cleanup** - Always backup database before running cleanup

4. **User Warning** - Warn users that deletion is permanent

---

## 🎯 **User Experience**

### **Frontend Behavior**

When a user deletes media:

1. **Confirmation Dialog** appears (already implemented)
2. **API Call** to `/api/media/{id}` DELETE endpoint
3. **Soft Delete** record + delete files
4. **Frontend Updates** - media disappears from list
5. **Success Message** - "Media deleted successfully"

### **Admin Options (Future Enhancement)**

You can add these features later:

- **Trash Bin** - View deleted items (last 30 days)
- **Restore Button** - Restore database records (files can't be recovered)
- **Bulk Cleanup** - Delete multiple soft-deleted items
- **Auto-Cleanup** - Automatically remove after X days

---

## 📝 **Migration Considerations**

### **Existing Deleted Records**

If you already have soft-deleted records in your database:

```bash
# View them first
php artisan media:cleanup-deleted

# Permanently remove
php artisan media:cleanup-deleted --force
```

### **Future Deletes**

All new deletions will automatically:
- Remove files from storage
- Soft-delete database record
- Work seamlessly with the frontend

---

## 🔄 **Alternative: Hard Delete**

If you want to skip soft deletes entirely:

### **Option 1: Force Delete in Code**
```php
$media->forceDelete();  // Permanent deletion
```

### **Option 2: Remove SoftDeletes Trait**
```php
// In Media.php model
class Media extends Model
{
    use HasFactory;  // Remove SoftDeletes trait
    // ...
}
```

**Note:** Not recommended! Soft deletes are a best practice.

---

## 📚 **Summary**

✅ **Soft Delete** is now properly implemented
✅ **Files are automatically deleted** when media is soft-deleted
✅ **Database records kept** for audit trail
✅ **Cleanup command** available for permanent deletion
✅ **Frontend works correctly** - deleted items don't show up
✅ **No orphaned files** - all files cleaned up automatically

Your media library now follows Laravel and industry best practices! 🎉

