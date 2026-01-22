# Quick Start Guide - Clinical Care System

## 🚀 Get Started in 5 Minutes

### 1. **Access the System**
   - URL: `http://localhost/clinical care system/`
   - Default login:
     - **Username**: `admin`
     - **Password**: `admin123`

### 2. **First-Time Setup**
   - Run database setup: `http://localhost/clinical care system/config/setup_database.php`
   - This creates all tables automatically
   - Change admin password after login

### 3. **Register Your First Mother**
   - Click: **Register Mother** in the menu
   - Fill in: Name, Phone, Date of Birth
   - System generates RFID card automatically
   - Print and distribute the card

### 4. **Record First Visit**
   - Mother scans RFID card at clinic
   - Go to: **RFID Scan** page
   - Card details load instantly
   - Record vital signs and assessment
   - System saves everything

### 5. **Send SMS Reminder**
   - Go to: **Send SMS** page
   - Select mother and visit date
   - SMS reminder sent automatically
   - Health tips sent daily

---

## 📱 Main Features Overview

### Dashboard
- See total mothers and today's visits
- Identify overdue appointments
- Quick overview of clinic activity

### RFID Scanning
- Scan mother's card to get instant records
- No typing required
- Faster check-in process

### Mother Registration
- Complete patient profile
- Automatic RFID card generation
- Emergency contact tracking

### Clinical Visit Recording
- Vital signs entry
- Postpartum assessment
- Medication prescriptions
- Next appointment scheduling

### SMS Notifications
- Appointment reminders
- Health tips (daily)
- Urgent alerts
- Scheduled messages

### Reports
- Monthly statistics
- Visit trends
- SMS delivery status
- Printable reports

---

## 👥 User Roles

| Role | Permissions | Menu Access |
|------|-----------|-----------|
| **Admin** | Full system access | All features + Users & Settings |
| **Doctor** | View/edit records, prescribe | Dashboard, RFID, Visits, Records |
| **Nurse** | Register & manage visits | Register, RFID, Visits, SMS |
| **Receptionist** | Patient registration only | Register, Mothers List |

---

## 🔑 Key Workflows

### Workflow 1: Register & Issue RFID Card
```
1. Staff goes to "Register Mother"
2. Enters patient information
3. System generates unique RFID card number
4. Print card and give to mother
5. Mother keeps card for future visits
```

### Workflow 2: Clinic Visit Process
```
1. Mother arrives at clinic
2. Staff: Go to "RFID Scan"
3. Mother scans her card
4. Previous records appear instantly
5. Staff records vital signs
6. Staff schedules next visit
7. Mother receives SMS reminder
```

### Workflow 3: Send Health Tips
```
1. Staff goes to "Send SMS"
2. Select health tip tab
3. Choose mother(s)
4. Select random or custom tip
5. Send immediately
6. Mother receives helpful information
```

---

## 📊 Sample Postpartum Timeline

**2 Weeks Postpartum**
- Check wound healing
- Monitor bleeding
- Assess breastfeeding
- Blood pressure check

**6 Weeks Postpartum**
- Full physical examination
- Postpartum depression screening
- Contraception counseling
- Return to exercise guidelines

**3 Months**
- Growth and development check
- Breastfeeding assessment
- Maternal health evaluation

**6 Months**
- Infant vaccination checks
- Maternal nutrition assessment
- Psychological well-being

---

## 💡 Health Tips Examples

The system includes built-in health tips such as:
- ✅ Proper breastfeeding techniques
- ✅ Postpartum exercise guidelines
- ✅ Nutrition for recovery
- ✅ Mental health awareness
- ✅ Sleep and rest importance
- ✅ Hygiene after delivery
- ✅ Signs of complications

---

## 🆘 Emergency Contacts

**Quick Alert System**:
1. Go to "Send SMS"
2. Select "Urgent Alert" tab
3. Type critical message
4. Send to mother immediately
5. Ideal for serious health concerns

---

## 📈 Monitoring Overdue Patients

**Dashboard shows**:
- ⚠️ Mothers overdue for check-ups
- 📅 Upcoming appointments (7 days)
- 📊 Today's visit count

**Action Required**:
- Send reminder SMS
- Contact by phone
- Schedule rescheduled appointment

---

## 🔐 Security Tips

1. **Change admin password** immediately
2. **Create individual staff accounts** (don't share login)
3. **Log out** when away from computer
4. **Backup database** regularly
5. **Keep phone numbers** confidential
6. **Audit logs** track all activities

---

## 📞 Common Tasks

### How to search for a mother?
- Click "Mothers List"
- Type name, phone, or RFID in search
- View complete profile

### How to view visit history?
- Find mother in list
- Click "View"
- See all past visits with notes

### How to schedule an appointment?
- Record visit → Enter "Next Visit Date"
- System automatically sends SMS reminder

### How to change health tips?
- Edit `config/constants.php`
- Update HEALTH_TIPS array
- Custom tips for your region

---

## 🎯 Success Metrics

Track these to measure system effectiveness:
- **Total mothers registered**: Target: 100+ in first month
- **RFID scan success rate**: Target: >95%
- **SMS delivery rate**: Target: >90%
- **Appointment attendance**: Target: >80%
- **Visit recording time**: Target: <5 min per visit

---

## 📞 Support

**For help with**:
- Database issues → Check INSTALLATION.md
- SMS configuration → See SMS Provider documentation
- RFID setup → Verify COM port and drivers
- General questions → Check README.md

---

**Ready to start? Login now!**
Username: `admin` | Password: `admin123`

*Remember: Change the password on first login!*
