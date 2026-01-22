# Installation & Setup Guide

## Step 1: Database Setup

### 1.1 Create Database
```sql
CREATE DATABASE clinical_care_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 1.2 Run Setup Script
1. Open your browser: `http://localhost/clinical care system/config/setup_database.php`
2. This will create all required tables
3. Note the default admin credentials:
   - Username: `admin`
   - Password: `admin123` (change this on first login!)

## Step 2: Configure SMS Gateway

### Option A: Using Twilio
1. Create Twilio account at https://www.twilio.com
2. Get your Account SID and Auth Token
3. Edit `config/constants.php`:
```php
define('TWILIO_SID', 'your_account_sid');
define('TWILIO_AUTH', 'your_auth_token');
define('TWILIO_PHONE', '+1234567890');
```

### Option B: Using Africa's Talking
1. Sign up at https://africastalking.com
2. Get API key
3. Edit `config/constants.php`:
```php
define('SMS_API_KEY', 'your_api_key');
define('SMS_SENDER', 'CLINICCARE');
```

## Step 3: RFID Reader Setup

### 3.1 Hardware Connection
1. Connect USB RFID reader to computer
2. Note the COM port (e.g., COM3, COM4)

### 3.2 Configuration
Edit `config/constants.php`:
```php
define('RFID_READER_PORT', 'COM3'); // Change to your port
```

### 3.3 Test Connection
Run from command line:
```cmd
php includes/RFIDReader.php
```

## Step 4: User Accounts

### 4.1 Change Admin Password
1. Login with admin/admin123
2. Go to Settings (if available)
3. Change password

### 4.2 Create Staff Accounts
1. Go to "Manage Users" (Admin only)
2. Add new users with appropriate roles:
   - **Doctor**: Full patient access
   - **Nurse**: Register and manage visits
   - **Receptionist**: Register patients

## Step 5: Initial Setup Checklist

- [ ] Database created and tables populated
- [ ] Admin password changed
- [ ] SMS gateway configured and tested
- [ ] RFID reader connected and configured
- [ ] Staff accounts created
- [ ] Tested login functionality
- [ ] Tested RFID card scanning
- [ ] Tested SMS sending

## Troubleshooting

### Database Connection Error
```
Error: Connection refused
```
**Solution**: 
- Ensure MySQL is running
- Check credentials in `config/database.php`
- Verify database exists

### RFID Reader Not Found
```
Failed to connect to serial port
```
**Solution**:
- Check reader is properly connected
- Verify correct COM port
- Install CH340 drivers if needed (for some readers)

### SMS Not Sending
```
CURL Error: Connection timeout
```
**Solution**:
- Verify internet connection
- Check SMS provider API key
- Test API manually
- Check firewall settings

### Login Not Working
**Solution**:
- Clear browser cookies
- Check database permissions
- Verify user account exists

## Production Deployment

### Security Checklist
- [ ] Change all default passwords
- [ ] Enable HTTPS/SSL
- [ ] Configure firewall
- [ ] Regular database backups
- [ ] Update password hashing (upgrade to Argon2)
- [ ] Implement rate limiting
- [ ] Enable audit logging
- [ ] Regular security updates

### Performance Optimization
- [ ] Enable database indexing
- [ ] Configure caching
- [ ] Optimize images
- [ ] Minify CSS/JS
- [ ] Enable GZIP compression
- [ ] Set up CDN

### Backup Strategy
Daily backups recommended:
```bash
# MySQL Backup
mysqldump -u root -p clinical_care_system > backup_$(date +%Y%m%d).sql

# Files Backup
tar -czf clinical_care_backup_$(date +%Y%m%d).tar.gz /path/to/system
```

## Maintenance

### Weekly
- Check SMS delivery status
- Verify overdue patient appointments
- Review audit logs

### Monthly
- Generate usage reports
- Update patient records
- Backup database

### Quarterly
- Review and update health tips
- Audit user access
- Update security patches

---
**For detailed feature documentation, see README.md**
