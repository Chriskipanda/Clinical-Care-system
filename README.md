# Clinical Care System - Postpartum Care Management

## Overview
A comprehensive clinical care management system designed for medical facilities to manage postpartum checkups for mothers using RFID card technology and SMS notifications.

## Key Features

### 1. **RFID Card Management**
- Each registered mother receives a unique RFID card
- Quick access to patient records by scanning the card
- Retrieve past medical history instantly
- Easy card replacement if lost or damaged

### 2. **Patient Registration & Management**
- Register new mothers with complete medical information
- Store date of birth, contact details, emergency contacts
- Track multiple children per mother
- Maintain comprehensive patient profiles

### 3. **Clinical Visit Recording**
- Record vital signs (Blood Pressure, Temperature, Pulse, Weight)
- Document postpartum assessments:
  - Vaginal bleeding status
  - Breastfeeding status
  - Emotional/mental health assessment
  - Fatigue and pain levels
  - Wound healing (for cesarean deliveries)
- Schedule next visit appointments
- Record prescriptions and medications

### 4. **SMS Notification System**
- **Appointment Reminders**: Automatic reminders for scheduled checkups
- **Health Tips**: Daily health tips for postpartum care
- **Urgent Alerts**: Send critical health alerts to mothers
- **Message Scheduling**: Queue messages for later delivery

### 5. **Dashboard & Analytics**
- Real-time statistics on mothers and visits
- Identify overdue patients requiring follow-up
- Monthly activity reports
- Visit type distribution analysis

### 6. **User Role Management**
- **Admin**: Full system access, user management
- **Doctor**: View/edit patient records, prescribe medications
- **Nurse**: Record visits, manage patient data
- **Receptionist**: Register patients, basic data entry

## System Requirements

### Technical
- **Server**: PHP 8.2+
- **Database**: MySQL 5.7+
- **Web Server**: Apache with mod_rewrite
- **Hardware**: RFID reader (USB/Serial) - Optional
- **RAM**: 512MB minimum, 2GB recommended
- **Storage**: 100MB minimum for installation

### Browser Compatibility
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari, Chrome Mobile)

### SMS Gateway
- Twilio, Africa's Talking, or local SMS provider
- SMS API credentials
- Sender ID configuration

### RFID Hardware
- USB or Serial RFID reader
- Compatible with standard RFID cards
- 125 kHz frequency recommended

## Installation

### 1. Database Setup
```
1. Create a new MySQL database: clinical_care_system
2. Go to: http://localhost/clinical care system/config/setup_database.php
3. Click setup to create all tables
4. Default admin credentials:
   - Username: admin
   - Password: admin123
```

### 2. Configuration
Edit `config/constants.php` with your settings:
```php
// SMS Provider
define('SMS_API_KEY', 'your_api_key');
define('TWILIO_SID', 'your_sid');
define('TWILIO_AUTH', 'your_token');

// RFID
define('RFID_READER_PORT', 'COM3');
```

### 3. Web Server
Place the project in: `C:\xampp\htdocs\clinical care system\`

Access at: `http://localhost/clinical care system/`

## Usage Guide

### Registering a Mother
1. Navigate to "Register Mother" menu
2. Enter personal information
3. System automatically generates RFID card number
4. Print and issue RFID card to mother

### Recording a Visit Using RFID
1. Go to "RFID Scan" page
2. Scan mother's RFID card
3. Previous records appear instantly
4. Record vital signs and assessment
5. Schedule next appointment
6. System sends SMS reminder automatically

### Sending SMS Notifications

#### Appointment Reminder
- Select mother
- Choose visit date
- SMS automatically sent day before

#### Health Tips
- Select mother
- Choose from predefined tips or custom message
- Send immediately or schedule

#### Urgent Alert
- Direct message for critical health issues
- Instant delivery

### Managing Mothers
- "Mothers List": View all registered mothers
- Search by name, phone, or RFID card
- View complete medical history
- Edit contact information

### Generating Reports
- Dashboard shows key metrics
- "Reports" page with detailed analytics
- Monthly activity trends
- Visit type distribution

## Database Schema

### Core Tables
- **mothers**: Patient information
- **babies**: Children records
- **clinical_visits**: Visit records
- **postpartum_assessment**: Detailed assessment data
- **rfid_cards**: Card management
- **sms_notifications**: SMS log
- **prescriptions**: Medication records
- **users**: Staff accounts
- **audit_logs**: System activity tracking

## API Endpoints

### Authentication
- `POST /api/auth/login.php` - User login
- `GET /api/auth/logout.php` - Logout

### RFID
- `POST /api/rfid/scan.php` - Scan card and get patient data

### Mothers
- `POST /api/mothers/register.php` - Register new mother
- `GET /api/mothers/get.php` - Get mother details

### Clinical Visits
- `POST /api/visits/record.php` - Record new visit
- `GET /api/visits/history.php` - Get visit history

### SMS
- `POST /api/sms/send.php` - Send SMS notification
- `GET /api/sms/pending.php` - Get pending messages

## Security Considerations

1. **Password Security**: Passwords hashed with bcrypt
2. **Session Management**: 1-hour timeout
3. **Role-Based Access**: Different permissions per role
4. **Input Validation**: All user inputs validated
5. **Audit Logging**: All actions logged
6. **Database**: Use strong passwords, regular backups

## Troubleshooting

### RFID Card Not Reading
- Check reader connection
- Verify serial port in settings
- Check card is within range
- Ensure card is not damaged

### SMS Not Sending
- Verify API credentials
- Check phone number format
- Ensure sufficient SMS credits
- Check internet connection

### Database Connection Error
- Verify MySQL is running
- Check credentials in `config/database.php`
- Ensure database exists
- Check user privileges

## Support & Maintenance

### Regular Tasks
- Monitor pending SMS messages
- Check for overdue patient appointments
- Review audit logs for suspicious activity
- Backup database regularly
- Update patient information

### Health Tips Customization
Edit the HEALTH_TIPS array in `config/constants.php` to add custom health tips for your region.

## Future Enhancements

- Mobile app for on-the-go record management
- Video consultation feature
- Integration with national health records
- Advanced analytics and AI-powered insights
- Multi-language support
- Offline mode capability

## Support Contact
For technical support or questions, contact the system administrator.

---
**Clinical Care System v1.0.0**
Last Updated: January 2026
