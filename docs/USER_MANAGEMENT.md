# User Management System Documentation

## Overview
The Admin User Management page allows administrators to:
- Add new users with specific roles
- Send user credentials via SMS or Email
- Manage user roles and statuses
- Deactivate users

## Features

### 1. Add New User
Admins can add new users with the following information:
- **Full Name**: User's complete name
- **Username**: Unique login username
- **Email**: User's email address
- **Phone Number**: Optional phone number for SMS credentials delivery
- **Password**: Initial password (temporary)
- **Role**: User's role in the system (Staff, Nurse, Doctor, Admin)

### 2. Send User Credentials
After creating a user, credentials can be sent via:

#### SMS Delivery
- Sends username and login information to phone number
- Requires phone number to be configured
- Used for quick notifications

#### Email Delivery
- Sends detailed credential information to email
- Includes temporary password and login instructions
- Always available if email is configured

#### Both Methods
- Sends credentials via both SMS and Email
- Ensures user receives information through multiple channels

### 3. User Roles
The system supports the following user roles:

| Role | Permissions | Use Case |
|------|-------------|----------|
| **Staff** | Basic access to system | General staff members |
| **Nurse** | Patient visit records, assigned visits | Nursing staff |
| **Doctor** | Patient management, visit details, prescriptions | Medical practitioners |
| **Admin** | Full system access, user management, configuration | System administrators |

### 4. User Management Actions
- **Update Role**: Change user's role inline from the table
- **Send Credentials**: Resend login credentials via SMS/Email
- **Deactivate**: Deactivate user account (cannot be undone directly, requires database access)
- **Status Tracking**: View when user was created and current status

## Workflow

### Step 1: Create User Account
1. Navigate to User Management page
2. Fill in all required fields (marked with *)
3. Click "Add User" button
4. User will be created and assigned an ID

### Step 2: Send Credentials
1. Locate the newly created user in the users table
2. Click "Send Credentials" button
3. Select delivery method (SMS, Email, or Both)
4. Click "Send Credentials" in the modal
5. User will receive login information

### Step 3: User First Login
1. User receives credentials via selected delivery method
2. User logs in using provided username and temporary password
3. System may prompt user to change password (optional)

## Database Schema

### users table (enhanced)
```sql
- id: Primary key
- username: Unique username
- email: User's email
- password: Hashed password
- phone: Optional phone number
- full_name: User's full name
- role: User's role (staff, nurse, doctor, admin)
- is_active: Account status (1 = active, 0 = inactive)
- created_at: Account creation timestamp
```

### credential_logs table
```sql
- id: Primary key
- user_id: Reference to users table
- method: Delivery method used (sms, email, both)
- sent_at: When credentials were sent
```

### audit_logs table
```sql
- id: Primary key
- admin_id: Admin who performed action
- action: Action performed
- target_user_id: Target user of action
- details: Additional details (JSON)
- created_at: When action was performed
```

## Configuration

### SMS Configuration
Ensure SMS settings are configured in `config/constants.php`:
```php
define('SMS_API_KEY', 'your_api_key');
define('SMS_SENDER', 'CLINIC');
```

### Email Configuration
Email is sent via PHP's mail() function. Ensure your server has mail configured or update send-credentials.php to use your email service.

## Security Considerations

1. **Password Security**: 
   - Passwords are hashed using bcrypt
   - Temporary passwords should be changed by users
   - Credentials are not stored in logs, only timestamps

2. **Access Control**:
   - Only admins can access user management
   - Users cannot modify their own role
   - Users cannot deactivate their own account

3. **Audit Trail**:
   - All user management actions are logged
   - Credentials sent are tracked with timestamps
   - Admin actions are recorded for compliance

## Troubleshooting

### SMS Not Sending
- Check phone number is in correct format (+254712345678)
- Verify SMS API credentials are configured
- Check SMS API account has available credits

### Email Not Sending
- Verify server has mail configured
- Check email address is valid
- Review server mail logs

### User Cannot Login
- Verify username matches exactly (case-sensitive)
- Check user is marked as active
- Confirm password is correct (case-sensitive)
- Check database connection

## Best Practices

1. **Account Creation**:
   - Use strong passwords for initial setup
   - Send credentials immediately after creation
   - Document created credentials securely

2. **Role Assignment**:
   - Assign minimum necessary permissions
   - Review roles regularly
   - Change roles when responsibilities change

3. **User Maintenance**:
   - Deactivate instead of deleting accounts
   - Keep audit logs for compliance
   - Review inactive accounts regularly

4. **Security**:
   - Use strong, unique passwords
   - Change temporary passwords regularly
   - Monitor access logs
   - Backup user data regularly
