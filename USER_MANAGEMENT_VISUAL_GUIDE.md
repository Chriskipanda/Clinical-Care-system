# User Management System - Visual Workflow Guide

## 📋 Complete User Lifecycle Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                    ADMIN USER MANAGEMENT                        │
└─────────────────────────────────────────────────────────────────┘

STEP 1: CREATE USER ACCOUNT
═══════════════════════════════════════════════════════════════════

    Admin navigates to:
    http://localhost/clinical%20care%20system/pages/users.php
                           ↓
    ┌─────────────────────────────────────────────────────────┐
    │  ADD NEW USER FORM                                      │
    ├─────────────────────────────────────────────────────────┤
    │  • Full Name: [Dr. John Mwangi          ]               │
    │  • Username:  [jmwangi                  ]               │
    │  • Email:     [john@clinic.local        ]               │
    │  • Phone:     [+254712345678            ]               │
    │  • Password:  [temporary_pass_123       ]               │
    │  • Role:      [Nurse / Doctor / Staff   ]               │
    │                                                          │
    │           [ ✓ ADD USER ]                               │
    └─────────────────────────────────────────────────────────┘
                           ↓
    System validates input and creates database record
                           ↓
    ✓ SUCCESS: "User added successfully! User ID: 5"
                           ↓
    New user appears in "All Users" table


STEP 2: SEND CREDENTIALS TO USER
═══════════════════════════════════════════════════════════════════

    Admin clicks [Send Credentials] button for new user
                           ↓
    ┌──────────────────────────────────────────────────────┐
    │         SEND CREDENTIALS MODAL DIALOG                │
    ├──────────────────────────────────────────────────────┤
    │  Username: jmwangi                                   │
    │  Email: john@clinic.local                            │
    │                                                      │
    │  Select delivery method:                             │
    │  ┌──────────────┐  ┌──────────────┐  ┌────────────┐ │
    │  │ 📱 SMS       │  │ 📧 Email     │  │ ✅ Both    │ │
    │  └──────────────┘  └──────────────┘  └────────────┘ │
    │                                                      │
    │  ⚠️ Note: User will receive login credentials       │
    │                                                      │
    │         [ Cancel ]  [ Send Credentials ]            │
    └──────────────────────────────────────────────────────┘
                           ↓
    Admin selects delivery method (e.g., "Both")
                           ↓
    [ Send Credentials ] clicked
                           ↓
    System processes:
    1. Validates admin access
    2. Retrieves user details
    3. Formats credentials message
    4. Sends via SMS
    5. Sends via Email
    6. Logs action in database
                           ↓
    ✓ SUCCESS: "Credentials sent successfully via both!"


STEP 3: USER RECEIVES CREDENTIALS
═══════════════════════════════════════════════════════════════════

    ┌─ SMS MESSAGE ─────────────────────────────────────────┐
    │                                                        │
    │  Welcome to Clinical Care System!                     │
    │  Your username is: jmwangi                            │
    │  Role: Nurse                                          │
    │  Please contact your administrator for password.      │
    │  Visit: http://localhost/clinical%20care%20system     │
    │                                                        │
    └────────────────────────────────────────────────────────┘

    ┌─ EMAIL MESSAGE ────────────────────────────────────────┐
    │  From: admin@clinicalcaresystem.local                 │
    │  Subject: Clinical Care System - Account Created      │
    │                                                        │
    │  Dear jmwangi,                                        │
    │                                                        │
    │  Your account has been created in the Clinical Care   │
    │  System. Here are your login credentials:             │
    │                                                        │
    │  Username: jmwangi                                    │
    │  Password: temporary_pass_123                         │
    │  Role: Nurse                                          │
    │  Login URL: http://localhost/...                      │
    │                                                        │
    │  Please log in using the credentials above.           │
    │                                                        │
    │  Best regards,                                        │
    │  Clinical Care System Administration                  │
    │                                                        │
    └────────────────────────────────────────────────────────┘


STEP 4: USER FIRST LOGIN
═══════════════════════════════════════════════════════════════════

    User receives SMS/Email with credentials
                           ↓
    User navigates to:
    http://localhost/clinical%20care%20system/index.php
                           ↓
    ┌──────────────────────────────────────────────────────┐
    │                   LOGIN PAGE                         │
    ├──────────────────────────────────────────────────────┤
    │  Username: [jmwangi                 ]                │
    │  Password: [temporary_pass_123  ●●●]                │
    │                                                      │
    │           [ LOGIN ]                                 │
    └──────────────────────────────────────────────────────┘
                           ↓
    System validates credentials:
    1. Check username exists
    2. Verify password matches hash
    3. Confirm account is active
    4. Check user role
                           ↓
    ✓ LOGIN SUCCESSFUL
                           ↓
    System creates session:
    ├─ user_id: 5
    ├─ username: jmwangi
    ├─ full_name: Dr. John Mwangi
    ├─ user_role: nurse
    └─ email: john@clinic.local
                           ↓
    ┌──────────────────────────────────────────────────────┐
    │          NURSE DASHBOARD                             │
    ├──────────────────────────────────────────────────────┤
    │  Welcome, Dr. John Mwangi!                           │
    │                                                      │
    │  ┌─────────────────────────────────────┐             │
    │  │ Pending Visits: 5                   │             │
    │  │ Completed Visits: 12                │             │
    │  │ Current Shift: Day                  │             │
    │  └─────────────────────────────────────┘             │
    │                                                      │
    │  [ View Assigned Visits ] [ Record Visit ] [ Profile]│
    └──────────────────────────────────────────────────────┘


STEP 5: USER ACCOUNT LIFECYCLE
═══════════════════════════════════════════════════════════════════

    User is now active and can:
    ✓ Access system features based on role
    ✓ Update profile information
    ✓ Record and manage visits
    ✓ View assigned patients/mothers
    ✓ Send SMS/Email notifications
    
    Admin can at any time:
    ✓ Change user role
    ✓ Resend credentials
    ✓ View user details
    ✓ Deactivate user account
    ✓ View audit logs of user actions


═══════════════════════════════════════════════════════════════════
```

## 📊 User Table Display

```
ALL USERS TABLE (Sorted by creation date)
═══════════════════════════════════════════════════════════════════

Full Name       │Username     │Email               │Phone          │Role   │Status  │Created    
────────────────┼─────────────┼────────────────────┼────────────────┼───────┼────────┼──────────
Dr. J. Mwangi   │jmwangi      │john@clinic.local   │+254712345678   │Nurse  │Active  │Jan 20, 2026
Jane Kipchoge   │jkipchoge    │jane@clinic.local   │+254722456789   │Nurse  │Active  │Jan 20, 2026
David Kariuki   │dkariuki     │david@clinic.local  │+254733567890   │Doctor │Active  │Jan 19, 2026
Sarah Ochieng   │sochieng     │sarah@clinic.local  │─              │Staff  │Active  │Jan 19, 2026
Admin User      │admin        │admin@clinic.local  │+254745678901   │Admin  │Active  │Jan 1, 2026


Action Buttons:
├─ [Send Credentials] → Opens modal for SMS/Email delivery
├─ [Change Role] → Dropdown to modify role
└─ [Deactivate] → Disable account (cannot undo easily)
```

## 🔄 Data Flow Diagram

```
┌──────────────────┐
│   Admin          │
│  (pages/users.   │
│    php)          │
└────────┬─────────┘
         │
         │ 1. Fill form & submit
         ↓
    ┌─────────────────────────────────────────────────────┐
    │   PHP Form Processor (pages/users.php)              │
    │   ├─ Validate input                                 │
    │   ├─ Hash password (bcrypt)                         │
    │   └─ Insert into users table                        │
    └────────┬────────────────────────────────────────────┘
             │
             │ 2. User created
             ↓
    ┌─────────────────────────────────────────────────────┐
    │   Database (users table)                            │
    │   ├─ id: 5                                          │
    │   ├─ username: jmwangi                              │
    │   ├─ email: john@clinic.local                       │
    │   ├─ password: $2y$10$... (hashed)                  │
    │   ├─ phone: +254712345678                           │
    │   ├─ full_name: Dr. John Mwangi                     │
    │   ├─ role: nurse                                    │
    │   └─ is_active: 1                                   │
    └────────┬────────────────────────────────────────────┘
             │
             │ 3. Admin clicks "Send Credentials"
             ↓
    ┌─────────────────────────────────────────────────────┐
    │   Send Credentials API                              │
    │   (api/auth/send-credentials.php)                   │
    │                                                     │
    │   ├─ Validate admin access                          │
    │   ├─ Load user details                              │
    │   ├─ Format credential messages                     │
    │   ├─ Send via SMS (SMSNotification)                 │
    │   ├─ Send via Email (PHP mail)                      │
    │   └─ Log in credential_logs table                   │
    └────────┬─────────────┬──────────────┬───────────────┘
             │             │              │
             │             │              │
       4.SMS │             │              │ 4.EMAIL
             │             │              │
             ↓             ↓              ↓
    ┌──────────────┐ ┌────────────────┐ ┌─────────────────┐
    │ SMS API      │ │ credential_logs│ │ Mail System     │
    │ Gateway      │ │ (audit trail)  │ │ (SMTP/Local)    │
    └──────────────┘ └────────────────┘ └─────────────────┘
             │
             │
             ↓
    ┌───────────────────────────────────────────────────┐
    │   User's Phone / Email                            │
    │   Receives credentials message                    │
    └───────────────────────────────────────────────────┘
             │
             │ 5. User copies credentials
             ↓
    ┌───────────────────────────────────────────────────┐
    │   Login Page (index.php)                           │
    │   ├─ Username: jmwangi                             │
    │   └─ Password: temporary_pass_123                  │
    └────────┬────────────────────────────────────────────┘
             │
             │ 6. Validate credentials
             ↓
    ┌─────────────────────────────────────────────────────┐
    │   Auth Class (includes/Auth.php)                    │
    │   ├─ Look up user in database                       │
    │   ├─ Verify password hash                           │
    │   ├─ Create session                                 │
    │   └─ Set session variables                          │
    └────────┬────────────────────────────────────────────┘
             │
             │ 7. Success - Redirect
             ↓
    ┌───────────────────────────────────────────────────┐
    │   User Dashboard                                  │
    │   ├─ Nurse: pages/nurses/dashboard.php            │
    │   ├─ Doctor: pages/doctors/dashboard.php          │
    │   └─ Admin: pages/admin-dashboard.php             │
    └───────────────────────────────────────────────────┘
```

## 🔐 Security & Audit Flow

```
ADMIN ACTION TRACKING
═════════════════════════════════════════════════════════════════

Event: Admin creates user "jmwangi"
   ↓
Logged to: credential_logs table
   ├─ id: 156
   ├─ user_id: 5
   ├─ method: "both"
   └─ sent_at: "2026-01-21 14:30:45"
   ↓
Can be queried: "Who sent credentials and when?"

Event: Admin changes user role
   ↓
Logged to: audit_logs table
   ├─ id: 892
   ├─ admin_id: 1
   ├─ action: "update_role"
   ├─ target_user_id: 5
   ├─ details: {"old_role": "staff", "new_role": "nurse"}
   └─ created_at: "2026-01-21 14:31:20"
   ↓
Can be queried: "Who changed what, when?"
```

## 📱 Delivery Methods Comparison

```
                    SMS             EMAIL           BOTH
────────────────────────────────────────────────────────────
Speed               Instant         Instant         Instant
Delivery Proof      Yes             No              Yes
Message Length      Limited         Full            Full
Phone Required      YES             NO              YES
Email Required      NO              YES             YES
Cost                Per message     Free            Per SMS + Free
Best for            Urgent          Detailed        Comprehensive
────────────────────────────────────────────────────────────
```

## ✅ Implementation Checklist

```
Pre-Implementation
─────────────────
☐ Backup database
☐ Test database migration SQL
☐ Verify SMS API credentials
☐ Check mail server configuration
☐ Review security settings

Implementation
──────────────
☐ Update database schema
☐ Verify files in place
☐ Test form submission
☐ Test SMS delivery
☐ Test email delivery
☐ Test user login
☐ Check audit logs
☐ Verify role assignment

Post-Implementation
───────────────────
☐ Monitor logs for errors
☐ Test with different roles
☐ Verify credential delivery
☐ Check database performance
☐ Review audit logs
☐ Document custom settings
```

This visual guide completes the user management system documentation!
