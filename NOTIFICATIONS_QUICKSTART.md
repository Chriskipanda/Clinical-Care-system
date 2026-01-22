# Quick Start: Notifications & Logo Upload

## 🎯 What's New?

Your Clinical Care System now has:
1. **Notification System** - Send announcements to all users
2. **Logo Upload** - Add your hospital logo to the navbar

---

## ⚡ Quick Start (Admin)

### Send Your First Notification

1. **Login** as Admin
2. Click **Admin Dashboard** in sidebar
3. Click **Send Notifications** (new admin tool)
4. Fill the form:
   ```
   Title: "Welcome to Clinical Care System"
   Message: "This is a test notification"
   Type: "info" (blue)
   Priority: "normal"
   Target: "all" (everyone)
   Expires In: "30" days
   Icon: "bell" (default)
   ```
5. Click **Send Notification**
6. Done! All users will see it

### Upload Your Hospital Logo

1. **Login** as Admin
2. Click **System Config** in Admin Dashboard
3. Scroll to **Logo & Images** section
4. **For Logo:**
   - Drag and drop your PNG/JPG file (or click to browse)
   - Click **Upload Logo**
   - See preview appear
5. **For Favicon (optional):**
   - Upload a square image for browser tab icon
6. Done! Logo appears next to "Clinical Care System" in navbar

---

## 🔔 Notification Types & Colors

| Type | Color | Best For |
|------|-------|----------|
| **info** | Blue | General information |
| **success** | Green | Positive announcements |
| **warning** | Yellow | Important notices |
| **alert** | Red | Urgent matters |
| **update** | Purple | System updates |

---

## ⭐ Priority Levels

| Level | Purpose |
|-------|---------|
| **low** | Regular notifications |
| **normal** | Standard importance |
| **high** | Important notifications |
| **urgent** | Requires immediate attention |

---

## 👥 Notification Targets

Send notifications to:
- **all** - Everyone
- **admin** - Administrators only
- **doctors** - Doctors only
- **nurses** - Nurses only
- **staff** - Staff only

---

## 👁️ For Regular Users

### View Notifications

1. Look for **red bell icon** in top navbar (if you have unread notifications)
2. Click the bell or go to **Notifications** in sidebar menu
3. See all notifications:
   - **Blue badges** = info
   - **Green badges** = success
   - **Yellow badges** = warning
   - **Red badges** = alert
   - **Purple badges** = update
4. Click **Mark as Read** to dismiss

### Badge Shows Count
- Red badge on bell = number of unread notifications
- Click bell = goes to Notifications page

---

## 📝 Example Notifications to Send

### System Maintenance
```
Title: System Maintenance Scheduled
Message: The system will be down on Sunday 2-4 AM for maintenance
Type: warning
Priority: high
Target: all
Expires: 7 days
```

### Great News
```
Title: New Feature Available!
Message: You can now upload custom logos in System Config
Type: success
Priority: normal
Target: all
Expires: 30 days
```

### Urgent Alert
```
Title: Security Update Required
Message: Please change your password immediately
Type: alert
Priority: urgent
Target: all
Expires: 1 day
```

---

## 🖼️ Logo Best Practices

### Recommended Logo Settings
- **Format**: PNG (for transparency) or JPG
- **Size**: 120px × 40px (fits navbar)
- **File Size**: Under 200KB (optimized)
- **Aspect Ratio**: Wide format works best

### Upload Tips
- Remove background (use PNG for transparency)
- Make text readable (white background navbar)
- Test in multiple browsers
- Keep resolution 2x for retina displays

---

## 🔒 Security Notes

✅ **Safe Features:**
- Only admins can send notifications
- Only view notifications for your role
- Logos stored safely with unique filenames
- Automatic cleanup of expired notifications

---

## ❓ FAQ

**Q: Can regular users send notifications?**
A: No, only admins can send notifications.

**Q: Where are uploaded logos stored?**
A: In the `/uploads/` folder on your server.

**Q: Can I delete old notifications?**
A: Yes, from the Notification Management page (admin only).

**Q: What if I upload a logo and it doesn't appear?**
A: Refresh the page. Also check that the file format is correct (JPG, PNG, GIF, WEBP).

**Q: Do notifications expire automatically?**
A: Yes, after the number of days you specify (1-365 days).

**Q: Can I schedule notifications for later?**
A: Not yet. Coming in a future update!

**Q: Are there notification sounds?**
A: Currently no, but this is planned for future releases.

---

## 🚀 Next Steps

1. ✅ Send your first notification to test
2. ✅ Upload your hospital logo
3. ✅ Ask your team to check for notifications
4. ✅ Use regular notifications for important announcements

---

## 📞 Need Help?

See full documentation: [NOTIFICATIONS_AND_UPLOADS.md](NOTIFICATIONS_AND_UPLOADS.md)

Check System Overview: [SYSTEM_OVERVIEW.md](SYSTEM_OVERVIEW.md)

---

**Ready to notify your users!** 🎉
