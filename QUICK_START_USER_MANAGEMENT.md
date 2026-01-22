# Quick Integration Guide - User Management System

## Prerequisites
- MySQL/MariaDB database running
- PHP with mail() support configured
- SMS API credentials (if using SMS)
- Admin access to user management

## Installation Steps

### Step 1: Database Schema Update
Execute this SQL in your MySQL client or phpMyAdmin:

```sql
-- Add new columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER email;
ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(255) AFTER password;

-- Create credential logs table
CREATE TABLE IF NOT EXISTS credential_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    method VARCHAR(50) NOT NULL COMMENT 'sms, email, or both',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_sent_at (sent_at)
);

-- Create audit logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    target_user_id INT,
    details JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_created_at (created_at)
);
```

### Step 2: Verify Files Are in Place

Check these files exist:
- ✓ `pages/users.php` - User management UI
- ✓ `api/auth/send-credentials.php` - Credentials API
- ✓ `docs/USER_MANAGEMENT.md` - Documentation

### Step 3: Configuration Check

#### SMS Configuration (optional)
If using SMS delivery, verify in `config/constants.php`:
```php
define('SMS_API_KEY', 'your_api_key_here');
define('SMS_SENDER', 'CLINIC');
```

#### Email Configuration (optional)
PHP mail() should work by default. If using custom mail:
Edit `api/auth/send-credentials.php` around line 130:
```php
// Update mail() call with your email service
mail($email, $email_subject, $email_body, $email_headers);
```

### Step 4: Verify Access Control

Make sure you're logged in as Admin account:
1. Log in to system
2. Navigate to: `http://localhost/clinical%20care%20system/pages/users.php`
3. You should see User Management page

## Usage Guide

### Adding a New User

1. **Go to User Management**
   - URL: `http://localhost/clinical%20care%20system/pages/users.php`

2. **Fill User Form**
   - Full Name: Enter complete name
   - Username: Enter unique login name
   - Email: Enter valid email
   - Phone: Enter phone number (optional but recommended for SMS)
   - Password: Enter initial password
   - Role: Select from dropdown

3. **Click "Add User"**
   - User account created
   - User ID displayed in success message

### Sending Credentials

1. **Locate User in Table**
   - Find user in "All Users" section
   - Look for "Send Credentials" button

2. **Click "Send Credentials"**
   - Modal dialog opens
   - Shows username and email

3. **Select Delivery Method**
   - SMS: Send via text message
   - Email: Send via email
   - Both: Send via both methods

4. **Click "Send Credentials"**
   - Credentials are sent
   - Success message appears
   - Page reloads

### User Receives Credentials

**Via SMS**:
```
Welcome to Clinical Care System! Your username is: jdoe. Role: Nurse. 
Please contact your administrator for password. Visit: http://localhost/...
```

**Via Email**:
```
Subject: Clinical Care System - Account Created

Dear jdoe,

Your account has been created in the Clinical Care System. Here are your login credentials:

Username: jdoe
Password: [Set by administrator]
Role: Nurse
Login URL: http://localhost/clinical%20care%20system/index.php

Please log in using the credentials provided by your administrator.
```

### User First Login

1. User receives credentials
2. Navigate to login page
3. Enter username: `jdoe`
4. Enter password: `[as received]`
5. Click Login
6. Redirected to dashboard

## Common Tasks

### Change User Role
1. Go to User Management
2. Find user in table
3. Click dropdown in Role column
4. Select new role
5. Dropdown auto-submits

### Deactivate User
1. Go to User Management
2. Find user in table
3. Click "Deactivate" button
4. Confirm dialog
5. User marked as inactive

### Resend Credentials
1. Go to User Management
2. Find user in table
3. Click "Send Credentials"
4. Select method
5. Click "Send Credentials"

### View User Details
Currently not visible in single user view, but all data shows in table:
- Full Name
- Username
- Email
- Phone
- Role
- Status
- Created Date

## Troubleshooting

### SMS Not Sending
**Problem**: Credentials sent but SMS not received
**Solutions**:
- Check phone number format (should be +254712345678)
- Verify SMS API credentials in config/constants.php
- Check SMS account balance
- Review SMS API logs

### Email Not Sending
**Problem**: Credentials sent but email not received
**Solutions**:
- Check email address is correct
- Verify server has mail() configured
- Check spam folder
- Review server mail logs

### "Access Denied" Error
**Problem**: Getting permission error on users.php
**Solutions**:
- Log in as admin user
- Check $_SESSION['user_role'] is set to 'admin'
- Clear browser cache and cookies
- Try different browser

### User Can't Login After Receiving Credentials
**Problem**: User enters correct credentials but login fails
**Solutions**:
- Check username is entered correctly (case-sensitive)
- Verify password wasn't mistyped in SMS/Email
- Check user is marked Active in table
- Try resending credentials
- Check user role is not set to inactive

### Modal Won't Open
**Problem**: "Send Credentials" button doesn't open modal
**Solutions**:
- Check browser console for JavaScript errors
- Clear browser cache
- Try different browser
- Check that JavaScript is enabled

## Database Verification

### Check Users Table
```sql
SELECT id, username, email, phone, full_name, role, is_active 
FROM users 
LIMIT 5;
```

### Check Credential Logs
```sql
SELECT * FROM credential_logs ORDER BY sent_at DESC LIMIT 10;
```

### Check Audit Logs
```sql
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 10;
```

## Performance Tips

1. **Regular Cleanup**: Archive old credential logs monthly
2. **Database Indexes**: Ensure indexes are created on foreign keys
3. **Backup**: Backup user and audit logs regularly
4. **Monitoring**: Check audit logs for suspicious activity

## Security Reminders

✓ Always use HTTPS in production
✓ Don't share passwords in plain text (use this system)
✓ Audit logs are for compliance - keep them secure
✓ Change admin passwords regularly
✓ Remove inactive users periodically
✓ Use strong passwords for initial user setup

## Support

For issues or questions:
1. Check `docs/USER_MANAGEMENT.md` for detailed documentation
2. Review browser console for JavaScript errors
3. Check PHP error logs for backend issues
4. Verify database tables are created
5. Confirm all files are in correct locations

## Next Steps

After successful setup:
1. ✓ Create test user
2. ✓ Send credentials via SMS
3. ✓ Send credentials via Email
4. ✓ Have test user log in
5. ✓ Test user role functionality
6. ✓ Monitor audit logs

## File Locations Reference

```
📁 clinical care system/
├── pages/
│   └── users.php ...................... User Management UI
├── api/
│   └── auth/
│       ├── login.php .................. Login endpoint
│       └── send-credentials.php ........ Credentials API
├── config/
│   ├── database.php ................... DB configuration
│   ├── constants.php .................. System settings
│   └── migrations/
│       └── 001_add_user_credentials_tracking.sql
├── docs/
│   └── USER_MANAGEMENT.md ............. Full documentation
└── IMPLEMENTATION_SUMMARY_USER_MANAGEMENT.md .. This file
```
