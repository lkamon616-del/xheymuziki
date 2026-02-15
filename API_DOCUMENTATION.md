# XHEYmusic Verification API Documentation

## Overview

The verification API provides endpoints for generating, verifying, and managing email verification codes for user authentication (signup/signin).

## Table of Contents

- [Endpoints](#endpoints)
- [Authentication](#authentication)
- [Email Services](#email-services)
- [Configuration](#configuration)
- [Usage Examples](#usage-examples)
- [Error Handling](#error-handling)

---

## Endpoints

### 1. Generate Verification Code

**Endpoint:** `POST /api/generate-code.php`

**Purpose:** Generate and send a verification code to the user's email.

**Request Body:**
```json
{
  "email": "user@example.com",
  "purpose": "signin"
}
```

**Request Parameters:**
- `email` (string, required): User's email address. Must be valid email format.
- `purpose` (string, required): One of `signin` or `signup`
  - `signin`: User signing into existing account
  - `signup`: New user registration

**Response (Success - 200):**
```json
{
  "success": true,
  "message": "Verification code sent to your email. Valid for 10 minutes.",
  "data": {
    "email": "user@example.com",
    "purpose": "signin",
    "expires_in": 600,
    "email_sent": true
  }
}
```

**Response (Error Examples):**

- **400 Bad Request** - Invalid input
```json
{
  "success": false,
  "message": "Invalid email address."
}
```

- **404 Not Found** - Email not registered (signin only)
```json
{
  "success": false,
  "message": "Email not registered. Please sign up first."
}
```

- **409 Conflict** - Email already registered (signup only)
```json
{
  "success": false,
  "message": "Email already registered."
}
```

- **500 Internal Server Error** - Server error
```json
{
  "success": false,
  "message": "Failed to create verification code."
}
```

---

### 2. Verify Code

**Endpoint:** `POST /api/verify-code.php`

**Purpose:** Verify that a submitted code is valid and matches the stored code.

**Request Body:**
```json
{
  "email": "user@example.com",
  "purpose": "signin",
  "code": "123456"
}
```

**Request Parameters:**
- `email` (string, required): User's email address
- `purpose` (string, required): Must match the purpose used when generating the code
- `code` (string, required): 6-digit verification code

**Response (Success - 200):**
```json
{
  "success": true,
  "message": "Verification code is valid.",
  "data": {
    "email": "user@example.com",
    "purpose": "signin",
    "verified": true
  }
}
```

**Response (Error Examples):**

- **400 Bad Request** - Missing required fields
```json
{
  "success": false,
  "message": "Email, purpose, and code are required."
}
```

- **401 Unauthorized** - Invalid code
```json
{
  "success": false,
  "message": "Invalid verification code."
}
```

- **404 Not Found** - No verification request found
```json
{
  "success": false,
  "message": "No verification request found for this email."
}
```

- **410 Gone** - Code expired
```json
{
  "success": false,
  "message": "Verification code has expired."
}
```

---

## Authentication

Currently, the APIs do not require authentication (open endpoints).

**Future Implementation:** Consider adding:
- Rate limiting per IP/email
- API key authentication
- CORS restrictions

---

## Email Services

The application supports multiple email service providers through the `EmailService` class.

### Supported Providers

#### 1. **PHP Mail** (Default)
Uses PHP's built-in `mail()` function. Works immediately but may have deliverability issues in production.

```php
$email_service = new EmailService('php_mail', [
    'FROM_EMAIL' => 'noreply@xheymusic.local'
]);
```

#### 2. **SMTP**
Send emails through an SMTP server. Requires PHPMailer library.

```bash
composer require phpmailer/phpmailer
```

Configuration (.env):
```
EMAIL_PROVIDER=smtp
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
SMTP_SECURE=tls
```

#### 3. **SendGrid**
Cloud-based email delivery service.

1. Get API key from [SendGrid](https://sendgrid.com)
2. Configure in .env:
```
EMAIL_PROVIDER=sendgrid
SENDGRID_API_KEY=SG.your-api-key-here
FROM_EMAIL=your-sender@xheymusic.sendgrid.net
```

#### 4. **MailerSend**
Premium email API service.

1. Get API key from [MailerSend](https://www.mailersend.com)
2. Configure in .env:
```
EMAIL_PROVIDER=mailersend
MAILERSEND_API_KEY=your-api-key-here
FROM_EMAIL=your-sender@xheymusic.mailersend.net
```

---

## Configuration

### Environment Variables

Create a `.env` file in the project root (copy from `.env.example`):

```bash
cp .env.example .env
```

**Key Configuration Options:**
- `EMAIL_PROVIDER`: Which email service to use
- `FROM_EMAIL`: Sender email address
- `VERIFICATION_CODE_EXPIRY`: Code expiration time in seconds (default: 600 = 10 minutes)

### Database Configuration

The API uses the existing `xheymusic_verifications` table:

```sql
CREATE TABLE xheymusic_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    code VARCHAR(32) NOT NULL,
    purpose VARCHAR(32) NOT NULL,
    expires_at INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(email),
    INDEX(purpose)
);
```

---

## Usage Examples

### Frontend JavaScript/Fetch

#### Step 1: Generate Code
```javascript
async function generateCode(email, purpose) {
  const response = await fetch('/api/generate-code.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      email: email,
      purpose: purpose
    })
  });

  const result = await response.json();
  
  if (result.success) {
    console.log('Code sent! Expires in:', result.data.expires_in, 'seconds');
    showCodeInput();
  } else {
    alert('Error: ' + result.message);
  }
}

// Usage
generateCode('user@example.com', 'signin');
```

#### Step 2: Verify Code
```javascript
async function verifyCode(email, purpose, code) {
  const response = await fetch('/api/verify-code.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      email: email,
      purpose: purpose,
      code: code
    })
  });

  const result = await response.json();
  
  if (result.success) {
    console.log('Code verified! Proceeding to next step...');
    redirectToNextPage();
  } else {
    alert('Error: ' + result.message);
  }
}

// Usage
verifyCode('user@example.com', 'signin', '123456');
```

### Complete Flow (HTML + JavaScript)

```html
<div id="verification-form">
  <input type="email" id="email" placeholder="Enter email">
  <select id="purpose">
    <option value="signin">Sign In</option>
    <option value="signup">Sign Up</option>
  </select>
  <button onclick="requestCode()">Request Code</button>
</div>

<div id="code-input" style="display: none;">
  <input type="text" id="code" placeholder="Enter 6-digit code" maxlength="6">
  <button onclick="submitCode()">Verify Code</button>
</div>

<script>
async function requestCode() {
  const email = document.getElementById('email').value;
  const purpose = document.getElementById('purpose').value;

  const response = await fetch('/api/generate-code.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, purpose })
  });

  const result = await response.json();
  if (result.success) {
    document.getElementById('verification-form').style.display = 'none';
    document.getElementById('code-input').style.display = 'block';
    alert(`Code sent to ${email}. Expires in ${result.data.expires_in} seconds`);
  } else {
    alert('Error: ' + result.message);
  }
}

async function submitCode() {
  const email = document.getElementById('email').value;
  const purpose = document.getElementById('purpose').value;
  const code = document.getElementById('code').value;

  const response = await fetch('/api/verify-code.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, purpose, code })
  });

  const result = await response.json();
  if (result.success) {
    alert('Verification successful!');
    // Redirect or proceed with authentication
  } else {
    alert('Error: ' + result.message);
  }
}
</script>
```

### cURL Examples

#### Generate Code
```bash
curl -X POST http://localhost/xheymusic/api/generate-code.php \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "purpose": "signin"
  }'
```

#### Verify Code
```bash
curl -X POST http://localhost/xheymusic/api/verify-code.php \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "purpose": "signin",
    "code": "123456"
  }'
```

---

## Error Handling

### HTTP Status Codes

| Code | Meaning | When |
|------|---------|------|
| 200 | Success | Code generated or verified successfully |
| 400 | Bad Request | Invalid input (missing/malformed data) |
| 404 | Not Found | Email not found or no verification request |
| 405 | Method Not Allowed | Wrong HTTP method (must be POST) |
| 409 | Conflict | Email already exists (for signup) |
| 410 | Gone | Code has expired |
| 500 | Server Error | Database or email service failure |

### Error Response Format

All errors follow this format:
```json
{
  "success": false,
  "message": "Human-readable error message",
  "data": {}
}
```

### Suggested Client-Side Error Handling

```javascript
async function handleVerification(endpoint, data) {
  try {
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });

    const result = await response.json();

    if (!response.ok) {
      switch (response.status) {
        case 400:
          showError('Please check your input and try again');
          break;
        case 404:
          showError('Email not found. Please sign up first.');
          break;
        case 409:
          showError('Email already registered. Please sign in instead.');
          break;
        case 410:
          showError('Code expired. Request a new one.');
          break;
        default:
          showError('An error occurred. Please try again later.');
      }
      return;
    }

    // Handle success
    return result.data;
  } catch (error) {
    showError('Network error. Please check your connection.');
    console.error(error);
  }
}
```

---

## Security Notes

1. **Rate Limiting:** Consider implementing rate limiting to prevent abuse:
   - Max 3 code generation requests per email per hour
   - Max 5 code verification attempts per code

2. **HTTPS:** Always use HTTPS in production

3. **CORS:** Configure CORS appropriately for your domain

4. **Code Format:** Codes are 6-digit numeric (000000-999999)

5. **Expiration:** Default 10 minutes (600 seconds)

6. **Deletion:** Codes are automatically deleted after successful verification

---

## Troubleshooting

### Email Not Received?

1. Check `/register_debug.log` for error messages
2. Verify email provider configuration
3. Check spam/junk folders
4. Test with supported email providers (SendGrid, MailerSend)

### "Code Expired" Error?

- Default expiration is 10 minutes
- User took too long to enter code
- Server time may be out of sync

### "Email Already Registered"?

- Use `signin` purpose instead of `signup`
- Or sign in with existing account

### API Returns 500 Error?

- Check `/register_debug.log` for details
- Verify database connection
- Ensure `xheymusic_verifications` table exists

---

## Future Enhancements

- [ ] SMS verification support
- [ ] Two-factor authentication (2FA)
- [ ] Code resend functionality with cooldown
- [ ] QR code backup codes
- [ ] Verification attempt rate limiting
- [ ] Email address verification workflow
