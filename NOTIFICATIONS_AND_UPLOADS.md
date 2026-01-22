# Notification System & Logo Upload Feature Guide

## Overview
This clinical care system now includes two important features:
1. **Real-Time Notification System** - For sending system-wide announcements to users
2. **Logo & Image Upload** - For custom hospital branding

---

## 🔔 Notification System

### Features

#### Admin-Side Features (Notification Management)
- **Create Notifications**: Send announcements to specific user roles or all users
- **Notification Types**: 5 types with visual indicators
  - `info` (Blue) - General information
  - `success` (Green) - Success messages
  - `warning` (Yellow) - Important warnings
  - `alert` (Red) - Critical alerts
  - `update` (Purple) - System updates
  
- **Priority Levels**: 4 levels for better visibility
  - `low` - Regular notifications
  - `normal` - Standard notifications
  - `high` - Important notifications
  - `urgent` - Critical notifications requiring immediate attention

- **Target Audience**: Send to specific roles
  - `all` - All logged-in users
  - `admin` - Administrators only
  - `doctors` - Doctors only
  - `nurses` - Nurses only
  - `staff` - Staff only

- **Expiration Dates**: Auto-expire notifications after set days (1-365)

- **Icon Selection**: Choose from Font Awesome icons
  - Pre-populated options for common scenarios
  - Support for custom Font Awesome classes

- **Statistics Dashboard**: View
  - Total notifications sent
  - Active notifications (not expired)
  - Unread notification count

#### User-Side Features (Notification Center)
- **Notification Bell**: In navbar with unread badge
  - Red badge shows unread count
  - Only appears when count > 0
  - Hover effect and accessible design

- **Notification Center** (`/pages/notifications.php`):
  - View all notifications filtered by role
  - Color-coded by notification type
  - Display details: sender, creation time, expiration
  - Mark notifications as read
  - Track read count

### Database Schema

```sql
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    notification_type VARCHAR(50),
    icon VARCHAR(100),
    priority VARCHAR(20),
    target_users VARCHAR(100),
    created_by INT,
    is_read BOOLEAN DEFAULT 0,
    read_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    INDEX idx_created_at (created_at),
    INDEX idx_is_read (is_read)
);
```

### Key Query Patterns

Get unread notifications for a user:
```php
SELECT * FROM notifications 
WHERE (target_users = 'all' OR target_users = 'user_role') 
AND is_read = 0 
AND (expires_at IS NULL OR expires_at > NOW())
ORDER BY priority DESC, created_at DESC;
```

Count unread notifications:
```php
SELECT COUNT(*) as count FROM notifications 
WHERE (target_users = 'all' OR target_users = 'user_role') 
AND is_read = 0 
AND (expires_at IS NULL OR expires_at > NOW());
```

Mark notification as read:
```php
UPDATE notifications 
SET is_read = 1, read_count = read_count + 1 
WHERE id = ? AND (target_users = 'all' OR target_users = 'user_role');
```

### Integration Points

1. **Navbar** (`includes/sidebar.php`):
   - Notification bell with unread badge
   - Real-time count query
   - Link to notification center

2. **Sidebar Menu** (`includes/sidebar.php`):
   - "Notifications" link in main menu
   - Unread count badge next to menu item
   - Position 2 (after Dashboard)

3. **Admin Panel** (`pages/admin-dashboard.php`):
   - "Send Notifications" link in admin section
   - Links to notification-management.php

### Files Involved

| File | Purpose |
|------|---------|
| `pages/notification-management.php` | Admin interface for creating/managing notifications |
| `pages/notifications.php` | User notification center |
| `includes/sidebar.php` | Navbar bell icon and sidebar menu integration |
| `config/database.php` | Database connection |

---

## 📁 Logo & Image Upload Feature

### Features

#### Logo Upload
- **Location**: System Config page (`/pages/system-config.php`)
- **Supported Formats**: JPG, PNG, GIF, WEBP
- **Max File Size**: 5MB
- **Interface**: Drag-and-drop with file preview
- **Storage**: `/uploads/` directory with timestamp naming
- **Display**: Automatically shown in navbar if uploaded

#### Favicon Upload
- **Purpose**: Browser tab icon
- **Supported Formats**: Same as logo (JPG, PNG, GIF, WEBP)
- **Recommended Format**: Square format (e.g., 32x32px)
- **Storage**: Same `/uploads/` directory
- **Config Storage**: Filename saved in `system_config.json`

### File Handling

#### Upload Process
1. Validate file extension (jpg, jpeg, png, gif, webp)
2. Validate MIME type
3. Validate file size (max 5MB)
4. Create `/uploads/` directory if not exists
5. Generate unique filename: `logo_[timestamp].[ext]`
6. Move file to `/uploads/` directory
7. Update `system_config.json` with filename

#### File Naming Convention
- Logo: `logo_1705761234.png`
- Favicon: `favicon_1705761234.png`
- Timestamp: Unix timestamp for uniqueness

#### Storage Location
```
/uploads/
  └── logo_1705761234.png
  └── favicon_1705761234.png
  └── [other uploads]
```

### Configuration Storage

The system stores uploaded file references in `config/system_config.json`:

```json
{
  "hospital_name": "Central Hospital",
  "logo_uploaded": "logo_1705761234.png",
  "favicon_uploaded": "favicon_1705761234.png",
  ...
}
```

### Integration Points

1. **System Config Page** (`pages/system-config.php`):
   - Logo upload form with drag-drop
   - Favicon upload form
   - File preview if already uploaded
   - Delete functionality

2. **Navbar** (`includes/sidebar.php`):
   - Logo displayed left of hospital name
   - Responsive sizing (max-width: 120px)
   - Object-fit: contain (preserves aspect ratio)

3. **Config Loading**:
   - Loads from `system_config.json`
   - Displays logo automatically if file exists
   - Handles missing files gracefully

### Files Involved

| File | Purpose |
|------|---------|
| `pages/system-config.php` | Logo/favicon upload interface |
| `includes/sidebar.php` | Logo display in navbar |
| `config/system_config.json` | Stores uploaded filenames |
| `/uploads/` | Storage directory |

---

## 🎨 CSS Styling

### Navbar Logo
```css
.navbar-logo {
    height: 40px;
    max-width: 120px;
    object-fit: contain;
    border-radius: 3px;
}
```

### Notification Bell
```css
.notification-bell {
    position: relative;
    color: white;
    font-size: 20px;
    cursor: pointer;
    text-decoration: none;
    transition: transform 0.3s ease;
}

.notification-bell:hover {
    transform: scale(1.1);
}

.notification-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #dc3545;
    color: white;
    padding: 2px 6px;
    border-radius: 50%;
    font-size: 11px;
    font-weight: bold;
    min-width: 20px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}
```

---

## 📋 User Workflows

### Sending a Notification (Admin)

1. Navigate to **Admin Dashboard** → **Send Notifications**
2. Fill notification form:
   - **Title**: Brief subject (e.g., "System Maintenance")
   - **Message**: Detailed content (supports formatting)
   - **Type**: Select notification type (info/success/warning/alert/update)
   - **Priority**: Set importance level
   - **Target**: Select audience (all/admins/doctors/nurses/staff)
   - **Icon**: Choose Font Awesome icon
   - **Expires In**: Days until auto-delete (1-365)
3. Click "Send Notification"
4. View dashboard statistics showing notification stats

### Viewing Notifications (User)

1. Look for **red notification bell** in top navbar (if unread count > 0)
2. Click bell or navigate to **Notifications** in sidebar
3. View all notifications:
   - Color-coded by type
   - Priority indicators
   - Read/unread status
   - Creation date and expiration
4. Click **Mark as Read** to dismiss notification

### Uploading Hospital Logo (Admin)

1. Navigate to **Admin Dashboard** → **System Config**
2. Scroll to **Logo & Images** section
3. For Logo:
   - Drag and drop PNG/JPG file or click to browse
   - Click "Upload Logo" button
   - Preview appears if successful
4. For Favicon:
   - Upload square format (32x32 recommended)
   - Appears in browser tab
5. Logo automatically displays in navbar next to hospital name

---

## 🔒 Security Considerations

### File Upload Security
- ✅ Extension whitelist: jpg, jpeg, png, gif, webp only
- ✅ MIME type validation
- ✅ File size limit: 5MB
- ✅ Automatic directory creation with proper permissions
- ✅ Timestamp-based unique filenames prevent overwrites

### Notification Security
- ✅ Role-based targeting prevents unauthorized viewing
- ✅ SQL prepared statements prevent injection
- ✅ HTML escaping in output prevents XSS
- ✅ Session-based user verification
- ✅ Database indexes for query performance

---

## 🚀 Performance Tips

1. **Notification Queries**: Use indexes on `created_at` and `is_read`
2. **Image Optimization**: 
   - Compress logo before upload (recommended < 200KB)
   - Use PNG for transparency, JPG for photographs
3. **Expiration Cleanup**: Consider periodic deletion of expired notifications
4. **Badge Updates**: Badge updates on page load; no real-time polling

---

## ⚠️ Known Limitations & Future Enhancements

### Current Limitations
- Notifications require page reload to update badge count
- No email/SMS integration yet
- No scheduled notifications (send at specific time)
- No notification templates (must compose each time)

### Planned Enhancements
- [ ] Real-time notification refresh using WebSockets
- [ ] Email notifications integration
- [ ] SMS notifications integration
- [ ] Notification templates library
- [ ] Scheduled notifications
- [ ] Read receipts and analytics
- [ ] Notification history/archive
- [ ] Customizable notification sounds
- [ ] Push notifications for mobile

---

## 📞 Support & Troubleshooting

### Notification Bell Not Showing
- Check if notifications table exists: `SHOW TABLES LIKE 'notifications';`
- Verify `includes/sidebar.php` is included in pages
- Check browser console for JavaScript errors

### Logo Not Displaying
- Verify file exists in `/uploads/` directory
- Check `system_config.json` has correct filename
- Ensure file is accessible (not corrupted)
- Try re-uploading logo

### Upload Fails with Error
- Check file format (must be jpg, jpeg, png, gif, webp)
- Verify file size < 5MB
- Ensure `/uploads/` directory is writable
- Check server disk space

### Notifications Not Appearing
- Verify notifications table created: Admin Dashboard shows count
- Check target_users field matches your role exactly
- Verify notification not expired (check expires_at)
- Clear browser cache and reload

---

## 📚 Related Documentation

- [System Overview](SYSTEM_OVERVIEW.md)
- [Admin Features Guide](ADMIN_FEATURES.md)
- [Quick Start Guide](QUICK_ACCESS_GUIDE.md)
- [Deployment Guide](DEPLOYMENT_COMPLETE.md)

---

**Last Updated**: 2024
**Version**: 1.0
**System**: Clinical Care System - Enterprise Edition
