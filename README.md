# Indian Tribe Backend - Gmail SMTP Integration

This backend system has been updated to use Gmail SMTP with PHPMailer for sending emails.

## Setup Instructions

### 1. Install PHPMailer via Composer

```bash
cd "Backend _php"
composer install
```

### 2. Configure Gmail SMTP Settings

Edit `config/mail.php` and update the following settings:

```php
$mail_config = [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'your-email@gmail.com', // Replace with your Gmail address
    'password' => 'your-app-password', // Replace with your Gmail app password
    'from_email' => 'your-email@gmail.com', // Replace with your Gmail address
    'from_name' => 'Indian Tribe',
    'encryption' => 'tls'
];
```

### 3. Generate Gmail App Password

1. Go to your Google Account settings
2. Navigate to Security → 2-Step Verification
3. Generate an App Password for "Mail"
4. Use this password in the `mail.php` configuration

### 4. Database Setup

Make sure you have the following tables in your `indian_tribe` database:

#### Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_verified BOOLEAN DEFAULT FALSE,
    agreed_terms BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### Email OTPs Table
```sql
CREATE TABLE email_otps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    otp_code VARCHAR(10) NOT NULL,
    verified BOOLEAN DEFAULT FALSE,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## Features

### Email Templates
- **OTP Email**: Beautiful HTML template with security warnings
- **Welcome Email**: Personalized welcome message after successful signup

### Security Features
- OTP expiration (10 minutes)
- Email verification required before signup
- Password hashing
- Input validation

## API Endpoints

### 1. Send OTP
- **URL**: `/routes/auth/send_otp.php`
- **Method**: POST
- **Parameters**: `email`
- **Response**: JSON with status and message

### 2. Verify OTP
- **URL**: `/routes/auth/verify_otp.php`
- **Method**: POST
- **Parameters**: `email`, `otp`
- **Response**: JSON with status and message

### 3. Signup
- **URL**: `/routes/auth/signup.php`
- **Method**: POST
- **Parameters**: `name`, `phone`, `email`, `password`, `confirm_password`, `agreed_terms`
- **Response**: JSON with status and message

### 4. Login
- **URL**: `/routes/auth/login.php`
- **Method**: POST
- **Parameters**: `email`, `password`
- **Response**: JSON with status, message, and user_id

## Error Handling

The system includes comprehensive error handling:
- Database connection errors
- Email sending failures
- Invalid OTP codes
- Expired OTP codes
- Duplicate email registrations
- Invalid input validation

## Testing

To test the email functionality:

1. Configure your Gmail settings
2. Send a POST request to `/routes/auth/send_otp.php` with an email
3. Check your email for the OTP
4. Verify the OTP using `/routes/auth/verify_otp.php`

## Troubleshooting

### Common Issues:

1. **"Failed to send email"**
   - Check Gmail app password
   - Verify SMTP settings
   - Ensure 2FA is enabled on Gmail

2. **"Connection failed"**
   - Check database credentials in `config/db.php`
   - Ensure MySQL service is running

3. **Composer not found**
   - Install Composer from https://getcomposer.org/
   - Run `composer install` in the project directory

## Security Notes

- Never commit your Gmail credentials to version control
- Use environment variables for sensitive data in production
- Regularly update PHPMailer for security patches
- Monitor email sending logs for suspicious activity # Indian_tribe-Backend
