# Template Variables Reference Guide

## Available Variables for SMS & Email Templates

This document lists all available template variables that can be used in SMS and email templates for automatic substitution.

---

## 📋 Patient Information Variables

### Basic Patient Details
```
{PATIENT_NAME}        - Full name of the patient (mother)
{PATIENT_FIRST_NAME}  - First name only
{PATIENT_LAST_NAME}   - Last name only
{PATIENT_PHONE}       - Contact phone number
{PATIENT_EMAIL}       - Email address
{PATIENT_DOB}         - Date of birth
{PATIENT_AGE}         - Current age
{PATIENT_ADDRESS}     - Full address
```

### Patient ID Information
```
{PATIENT_ID}          - Database patient ID
{PATIENT_RFID}        - RFID card number
{PATIENT_CODE}        - Clinical code/reference
```

---

## 📅 Appointment Variables

### Appointment Details
```
{APPOINTMENT_DATE}    - Date of appointment (YYYY-MM-DD format)
{APPOINTMENT_TIME}    - Time of appointment (HH:MM format)
{APPOINTMENT_TYPE}    - Type of appointment (checkup, follow-up, etc.)
{APPOINTMENT_ID}      - Appointment reference number
{APPOINTMENT_DURATION} - Duration in minutes
{APPOINTMENT_LOCATION} - Department or clinic location
```

### Appointment Reminders
```
{APPOINTMENT_REMINDER_DAYS}  - Days until appointment
{APPOINTMENT_RESCHEDULE_LINK} - Link to reschedule
{APPOINTMENT_CONFIRM_LINK}    - Link to confirm appointment
```

---

## 🏥 Clinical Visit Variables

### Visit Information
```
{VISIT_DATE}          - Date of clinical visit
{VISIT_TIME}          - Time of visit
{VISIT_TYPE}          - Type of visit (routine, urgent, follow-up, etc.)
{VISIT_ID}            - Visit reference number
{HEALTH_STATUS}       - Current health status (good, fair, poor)
{VISIT_NOTES}         - Clinical notes summary
```

### Visit Outcomes
```
{DIAGNOSIS}           - Diagnosis from visit
{TREATMENT_PLAN}      - Treatment recommendations
{MEDICATIONS}         - Prescribed medications
{FOLLOW_UP_DATE}      - Next follow-up date
{NEXT_VISIT_DATE}     - Next scheduled visit
{NEXT_VISIT_TIME}     - Time of next visit
```

---

## 👨‍⚕️ Doctor/Staff Variables

### Healthcare Provider Information
```
{DOCTOR_NAME}         - Name of attending doctor
{DOCTOR_SPECIALITY}   - Medical specialization
{DOCTOR_PHONE}        - Doctor's contact number
{DOCTOR_EMAIL}        - Doctor's email
{NURSE_NAME}          - Name of attending nurse
{STAFF_NAME}          - Name of staff member
{PROVIDER_TITLE}      - Title/position
```

---

## 🏨 Clinic/Hospital Variables

### Hospital Information
```
{CLINIC_NAME}         - Hospital/Clinic name
{CLINIC_CODE}         - Hospital code
{CLINIC_PHONE}        - Main phone number
{CLINIC_EMAIL}        - Main email address
{CLINIC_ADDRESS}      - Full address
{CLINIC_WEBSITE}      - Website URL
{CLINIC_HOURS}        - Operating hours
{CLINIC_EMERGENCY}    - Emergency contact
{CLINIC_LOCATION}     - Specific department/location
```

---

## 💊 Health & Medical Variables

### Health Information
```
{HEALTH_TIP_TITLE}    - Title of health tip
{HEALTH_TIP_CONTENT}  - Content of health tip
{HEALTH_METRIC}       - Health measurement/metric
{BLOOD_PRESSURE}      - Blood pressure reading
{WEIGHT}              - Patient weight
{HEIGHT}              - Patient height
{TEMPERATURE}         - Body temperature
{BLOOD_TYPE}          - Blood type
```

### Prescription Variables
```
{PRESCRIPTION_ID}     - Prescription number
{PRESCRIPTION_DATE}   - Date prescription was issued
{READY_DATE}          - Date prescription is ready
{MEDICATION_NAME}     - Name of medication
{MEDICATION_DOSAGE}   - Dosage instructions
{MEDICATION_REFILLS}  - Number of refills available
{PICKUP_LOCATION}     - Where to pick up prescription
```

---

## 👤 User Account Variables

### User Information
```
{USER_NAME}           - Username
{USER_EMAIL}          - User email
{USER_PHONE}          - User phone
{USER_ROLE}           - User role (admin, doctor, nurse, staff)
{USER_ID}             - User ID number
```

### Account Access
```
{RESET_LINK}          - Password reset link
{ACTIVATION_LINK}     - Account activation link
{CONFIRMATION_CODE}   - Confirmation/verification code
{TEMPORARY_PASSWORD}  - Temporary password
{LOGIN_LINK}          - Login URL
```

### Notifications
```
{NOTIFICATION_TYPE}   - Type of notification
{NOTIFICATION_MESSAGE} - Notification message
{NOTIFICATION_DATE}   - Date of notification
```

---

## 📊 System/Administrative Variables

### System Information
```
{SYSTEM_NAME}         - System name
{SYSTEM_VERSION}      - System version
{SYSTEM_DATE}         - Current system date
{SYSTEM_TIME}         - Current system time
{REPORT_PERIOD}       - Date range for report
```

### Statistical Variables
```
{TOTAL_PATIENTS}      - Total number of patients
{TOTAL_VISITS}        - Total visits in period
{ACTIVE_USERS}        - Number of active users
{COMPLETION_RATE}     - Completion percentage
{SUCCESS_RATE}        - Success percentage
```

---

## 🎯 Common Template Examples

### SMS Appointment Reminder
```
Dear {PATIENT_NAME},

This is a reminder about your appointment at {CLINIC_NAME}.

Date: {APPOINTMENT_DATE}
Time: {APPOINTMENT_TIME}

Please arrive 10 minutes early.
For questions: {CLINIC_PHONE}
```

### Email Visit Summary
```
Dear {PATIENT_NAME},

Thank you for visiting {CLINIC_NAME} on {VISIT_DATE}.

Visit Type: {VISIT_TYPE}
Health Status: {HEALTH_STATUS}
Doctor: {DOCTOR_NAME}

Follow-up: {NEXT_VISIT_DATE}

Best regards,
{CLINIC_NAME} Team
```

### Health Tip Distribution
```
Dear {PATIENT_NAME},

This week's health tip:

Title: {HEALTH_TIP_TITLE}
Content: {HEALTH_TIP_CONTENT}

Stay healthy!

{CLINIC_NAME}
Phone: {CLINIC_PHONE}
```

### Password Reset Email
```
Dear {USER_NAME},

Click the link below to reset your password:

{RESET_LINK}

This link expires in 24 hours.

If you didn't request this, please ignore.

{CLINIC_NAME}
```

---

## 🔧 Variable Usage Tips

### Best Practices
1. **Always include patient name** for personalization
2. **Use official clinic name** for consistency
3. **Include contact information** for important messages
4. **Provide links** for interactive features
5. **Keep messages concise** for SMS (under 160 chars)
6. **Use date/time format** consistently

### Common Mistakes to Avoid
- ❌ Forgetting curly braces: `PATIENT_NAME` (should be `{PATIENT_NAME}`)
- ❌ Using wrong variable names (case-sensitive)
- ❌ Missing required variables in important templates
- ❌ Including too many variables (readability)
- ❌ Not testing variable substitution before sending

### Testing Variables
1. Check template in admin panel
2. Verify all variables are recognized
3. Test with sample patient data
4. Confirm output is readable
5. Check message length (especially SMS)

---

## 📝 Variable Availability by Template Type

### SMS Templates - Recommended Variables
- Patient name, phone, clinic info
- Appointment/visit dates and times
- Doctor names
- Clinic contact details
- Keep under 160 characters

### Email Templates - All Variables Available
- Can use extensive variable sets
- Support HTML formatting
- Include rich details and links
- More flexible with length

### Health Tips - Content Variables
- Health topic titles and content
- Patient target audience
- Clinic information
- Distribution frequency

---

## 🔐 Security Considerations

- ✅ Variables are safely escaped in templates
- ✅ No personal data visible in template editor
- ✅ Variables replaced only when sending
- ✅ Audit trail tracks variable usage
- ✅ All substitutions logged for compliance

---

## 📞 Support

For questions about template variables:
1. Check this reference guide
2. Review example templates
3. Test in admin panel
4. Check system audit logs for issues

---

**Version**: 1.0
**Last Updated**: Current Implementation
**Status**: Complete Reference
