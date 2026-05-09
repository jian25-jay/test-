# Admin Registration System with Email Confirmation

## Overview
This new system allows existing admins to register new admin accounts with email confirmation verification. New admins must confirm their registration via a unique token link before their account is activated.

## Files Added/Modified

### New Files
1. **register_admin.php** - Admin registration page (access only for current admins)
2. **confirm_admin.php** - Email confirmation page for new admins
3. **add_admin_registration_system.sql** - Migration script for existing databases

### Modified Files
1. **create_tables.sql** - Added `pending_admin_registrations` table
2. **admin_dashboard.php** - Added "Register New Admin" button

## Database Changes

### New Table: `pending_admin_registrations`
Stores pending admin registrations awaiting confirmation:

```sql
CREATE TABLE pending_admin_registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(255) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  confirmation_token VARCHAR(255) NOT NULL UNIQUE,
  registered_by INT NOT NULL,
  status ENUM('pending', 'confirmed', 'rejected', 'expired') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  confirmed_at TIMESTAMP NULL,
  expired_at TIMESTAMP NULL,
  FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE CASCADE
);
```

**Columns:**
- `id` - Unique registration ID
- `username` - New admin's username
- `email` - New admin's email
- `password` - Hashed password
- `confirmation_token` - Unique 64-character hex token for verification
- `registered_by` - Admin ID who created this registration
- `status` - Registration status (pending, confirmed, rejected, expired)
- `created_at` - Registration creation timestamp
- `confirmed_at` - When the registration was confirmed
- `expired_at` - When the registration expired

## Setup Instructions

### For New Installations
The `pending_admin_registrations` table is automatically created when you run:
```bash
mysql -u root event_reservationn < create_tables.sql
```

### For Existing Installations
To add the admin registration system to an existing database:

1. Run the migration script:
```bash
mysql -u root event_reservationn < add_admin_registration_system.sql
```

2. Verify the table was created:
```bash
mysql -u root event_reservationn -e "DESCRIBE pending_admin_registrations;"
```

## How It Works

### Step 1: Current Admin Registers New Admin
1. Login as an existing admin
2. Click "🔐 Register New Admin" button on the admin dashboard
3. Fill in the new admin's details:
   - Username
   - Email
   - Password
   - Confirm Password
4. Click "Create Admin Registration"

### Step 2: Share Confirmation Link
After registration, the system displays a confirmation link:
```
confirm_admin.php?token=<unique-token>
```

Share this link with the new admin via email or another secure method.

### Step 3: New Admin Confirms Registration
1. New admin clicks the confirmation link
2. The system verifies the token
3. If valid, the admin account is automatically created in the `users` table
4. The pending registration is marked as "confirmed"
5. New admin is redirected to login and can use their credentials

### Step 4: Login
New admin can now login with the username and password they registered with.

## Features

✅ **Email Confirmation** - New admins must confirm their identity via token link
✅ **Secure Token Generation** - Uses 32 random bytes converted to hex (64 characters)
✅ **Status Tracking** - All registrations are tracked with status (pending, confirmed, rejected, expired)
✅ **Admin Oversight** - Current admins can see pending and confirmed registrations
✅ **Audit Trail** - Tracks which admin created each registration
✅ **Password Security** - Passwords are hashed using PHP's PASSWORD_DEFAULT algorithm

## Security Considerations

1. **Token Security** - Tokens are 64-character random hex strings
2. **One-time Use** - Tokens can only be used once; after confirmation, they're invalid
3. **Admin-only Access** - Only current admins can register new admins
4. **Validation** - Usernames and emails are validated before registration
5. **Duplicate Prevention** - Prevents duplicate usernames/emails in both confirmed and pending registrations

## Troubleshooting

### Confirmation Link Not Working
- Check that the token was copied correctly
- Ensure the URL is not broken or modified
- Verify that `confirm_admin.php` exists in the root directory

### Registration Shows as "Pending" but Should Be Confirmed
- Click the confirmation link again
- If you've already confirmed, the system will show a success message

### Can't See Registration Page
- Ensure you're logged in as an admin
- Only admins can access `register_admin.php`
- Regular users will be redirected to the home page

## Management Pages

### Register New Admin (`register_admin.php`)
- **Access:** Admin-only
- **Shows:** 
  - Form to register new admin
  - List of all current active admins
  - List of pending registrations with their status

### Confirm Registration (`confirm_admin.php`)
- **Access:** Public (but requires valid token)
- **Shows:**
  - Confirmation status
  - Success message with login link
  - Error messages if token is invalid/expired

## Future Enhancements

Possible improvements to the admin registration system:

1. **Email Integration** - Automatically send confirmation email to new admin
2. **Expiration** - Set token expiration time (e.g., 24 hours)
3. **Rejection Option** - Allow admins to reject pending registrations
4. **Resend Token** - Option to resend confirmation token if expired
5. **Admin Approval Workflow** - Additional approval step before confirmation
6. **Role Management** - Different admin roles with different permissions
7. **Activity Logging** - Log all admin registration activities
8. **Email Notifications** - Notify existing admins when someone registers

## Example Workflow

```
Admin A logs in
    ↓
Clicks "Register New Admin"
    ↓
Fills in New Admin B's details
    ↓
System generates confirmation token
    ↓
Displays confirmation link to Admin A
    ↓
Admin A shares link with Admin B
    ↓
Admin B clicks confirmation link
    ↓
System verifies token and creates admin account
    ↓
Admin B sees success message
    ↓
Admin B logs in with their credentials
    ↓
Admin B now has full admin access
```

## Files Reference

| File | Purpose | Access |
|------|---------|--------|
| `register_admin.php` | Register new admin | Admin only |
| `confirm_admin.php` | Confirm registration | Public (token required) |
| `admin_dashboard.php` | Admin dashboard | Admin only |
| `create_tables.sql` | Database schema | Setup only |
| `add_admin_registration_system.sql` | Migration script | Setup only |

