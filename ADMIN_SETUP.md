# Event Reservation System - Admin Setup Guide

## Quick Start for Admin Account

### Method 1: Using the Web Interface (Easiest)

1. **First Database Setup:**
   - Import `create_tables.sql` into your MySQL database
   
2. **Create Admin Account:**
   - Navigate to: `http://localhost/event%20recervation/create_admin.php`
   - Fill in the admin username, email, and password
   - Click "Create Admin Account"
   - You'll be directed to login

3. **Login as Admin:**
   - Go to: `http://localhost/event%20recervation/login.php`
   - Enter your admin credentials
   - Click on the "Admin Dashboard" button on the home page

### Method 2: Using SQL (For Existing Databases)

If you want to convert an existing user to admin or have already run the initial setup:

1. Open `admin_setup.sql` in a SQL client (phpMyAdmin, MySQL Workbench, etc.)
2. Update the username and email as needed
3. Run the SQL script
4. The password for the default account is `admin123`
5. **Change the password after first login!**

## What's New

### Files Added:
- **admin_dashboard.php** - Main admin interface showing all users and reservations
- **create_admin.php** - Web-based admin account creation tool
- **admin_setup.sql** - SQL script to create admin user

### Files Modified:
- **create_tables.sql** - Added `role` column to users table
- **login.php** - Now stores user role in session
- **register.php** - Sets default role to 'user' for new registrations
- **index.php** - Shows "Admin Dashboard" link for admin users

## Admin Dashboard Features

### Users Tab:
- View all registered users
- See number of reservations per user
- View user join dates

### Reservations Tab:
- View all reservations across all users
- See which user made each reservation
- View event dates and seats reserved

### Statistics:
- Total number of users
- Total number of reservations
- Total seats reserved

## User Roles

### Regular User:
- Can create new reservations
- Can view their own reservations
- Can edit their own reservations
- Can delete their own reservations

### Admin:
- Can view all users and their information
- Can view all reservations in the system
- Can view statistics and analytics
- All regular user features

## Database Schema Changes

The `users` table now includes a `role` column:

```sql
ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user';
```

Possible values:
- `'user'` - Regular user (default)
- `'admin'` - Administrator

## Security Notes

1. **Default Password:** If using the SQL setup method, the default password is `admin123`
2. **Change Password:** Admin users should change their password immediately after first login
3. **Access Control:** Only admin accounts can access the admin dashboard
4. **Session Security:** The role is stored in the PHP session for security

## Troubleshooting

### Can't Access Admin Dashboard?
- Make sure you're logged in
- Verify your account has `role = 'admin'` in the database
- Check that your session hasn't expired

### SQL Errors When Running create_tables.sql?
- Make sure the database doesn't already exist, or drop it first
- Ensure your MySQL user has proper permissions

### "Admin already exists" message?
- This means an admin account has already been created
- If you need to reset it, delete the admin user from the database and try again

## Support

For issues or questions, check the following:
1. Ensure all files are in the correct directory: `c:\xampp\htdocs\event recervation\`
2. Verify MySQL is running
3. Check that the database connection in `db.php` is correct
