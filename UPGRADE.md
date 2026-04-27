# Upgrade Instructions (if you already have the database set up)

Run these SQL commands in phpMyAdmin to add hotel media columns:

```sql
ALTER TABLE `hotels` ADD COLUMN IF NOT EXISTS `images` TEXT COMMENT 'JSON array of image filenames';
ALTER TABLE `hotels` ADD COLUMN IF NOT EXISTS `pdf_brochure` VARCHAR(255) COMMENT 'PDF brochure filename';
```

Also create the uploads directory on your server:
```
public_html/crm/uploads/hotels/   ← create this folder, chmod 755
```

The uploads folder needs to be writable by PHP:
```bash
chmod -R 755 public_html/crm/uploads/
```

## Fix: Remove GENERATED column (if you get "balance" errors)
If your hosting MySQL doesn't support GENERATED columns, run:
```sql
ALTER TABLE `bookings` DROP COLUMN `balance`;
ALTER TABLE `bookings` ADD COLUMN `balance` DECIMAL(10,2) DEFAULT 0;
```
