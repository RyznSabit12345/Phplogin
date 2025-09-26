# Email Activation System Setup Instructions

## Overview
This system implements email activation for user registration. When a user registers, they receive an activation link via email that they must click before they can log in.

## Setup Steps

### 1. Database Setup
1. Create a MySQL database named `login_email_verification`
2. Import the SQL file: `login_email_verification.sql`
3. The database includes a `tbl_user` table with an `activation_token_hash` field

### 2. Gmail Configuration
1. **Enable 2-Factor Authentication** on your Gmail account
2. **Generate an App Password**:
   - Go to Google Account settings
   - Security → 2-Step Verification → App passwords
   - Generate a new app password for "Mail"
   - Use this password in the email configuration

### 3. Email Configuration
Update the file `config/email_config.php` with your Gmail credentials:
```php
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('FROM_EMAIL', 'your-email@gmail.com');
define('FROM_NAME', 'Your Name');
```

### 4. File Structure
```
Dumz/
├── config/
│   └── email_config.php          # Email settings
├── conn/
│   └── conn.php                  # Database connection
├── endpoint/
│   ├── add-user.php             # Registration with email activation
│   └── login.php                # Login with activation check
├── img/
│   └── bg.jpg                   # Background image
├── activate.php                 # Email activation handler
├── home.php                     # Protected page
├── index.php                    # Login/Registration form
└── login_email_verification.sql # Database schema
```

## How It Works

### Registration Process
1. User fills out registration form
2. System generates a unique activation token
3. Token hash is stored in database
4. Activation email is sent to user's email
5. User account is created but not activated

### Activation Process
1. User clicks activation link in email
2. System verifies the token
3. If valid, activation token is cleared (account activated)
4. User can now log in

### Login Process
1. User enters credentials
2. System checks if account is activated
3. If not activated, user is prompted to check email
4. If activated, login proceeds normally

## Security Features
- Passwords are hashed using PHP's `password_hash()`
- Activation tokens are hashed before storage
- Tokens are single-use (cleared after activation)
- SQL injection protection with prepared statements

## Testing
1. Register a new account
2. Check your email for activation link
3. Click the activation link
4. Try to log in with the new account

## Troubleshooting
- **Email not sending**: Check Gmail app password and SMTP settings
- **Activation link not working**: Verify URL paths and database connection
- **Database errors**: Ensure database exists and credentials are correct

## Files Modified/Created
- ✅ `conn/conn.php` - Fixed database name
- ✅ `endpoint/add-user.php` - Enhanced email template and error handling
- ✅ `endpoint/login.php` - Fixed redirect URLs
- ✅ `activate.php` - Improved error handling and UI
- ✅ `config/email_config.php` - New configuration file
- ✅ `SETUP_INSTRUCTIONS.md` - This documentation
