# Verification API - Quick Start Guide

## 📋 What Was Created

### 1. **API Endpoints** (`/api/` folder)
- **`generate-code.php`** - Generate and send verification codes
- **`verify-code.php`** - Verify submitted codes
- **`test.html`** - Interactive API tester interface

### 2. **Email Service** (`EmailService.php`)
- Supports PHP Mail, SMTP, SendGrid, and MailerSend
- Beautiful HTML email templates
- Automatic fallback to logging if email fails

### 3. **Configuration Files**
- **`.env.example`** - Configuration template (copy to `.env` and customize)
- **`API_DOCUMENTATION.md`** - Complete API documentation
- **`API_QUICKSTART.md`** - This file

---

## 🚀 Getting Started

### Step 1: Set Up Configuration (.env)

```bash
# Copy the example configuration
cp .env.example .env

# Edit .env with your settings
# Default is PHP Mail (no additional configuration needed)
```

**For local testing with PHP Mail:**
- Email will be logged to `/register_debug.log`
- This is perfect for development

**For production, use one of these providers:**

#### Option A: Gmail SMTP
```
EMAIL_PROVIDER=smtp
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
SMTP_SECURE=tls
FROM_EMAIL=your-email@gmail.com
```
[Generate App Password](https://myaccount.google.com/apppasswords)

#### Option B: SendGrid
```
EMAIL_PROVIDER=sendgrid
SENDGRID_API_KEY=SG.your-api-key
FROM_EMAIL=your-sender@sendgrid.net
```
[Get SendGrid API Key](https://sendgrid.com/)

#### Option C: MailerSend
```
EMAIL_PROVIDER=mailersend
MAILERSEND_API_KEY=your-api-key
FROM_EMAIL=your-sender@mailersend.net
```
[Get MailerSend API Key](https://www.mailersend.com/)

---

## 🧪 Testing the API

### Method 1: Using the Interactive Tester

Open in your browser:
```
http://localhost/xheymusic/api/test.html
```

1. Enter email and purpose
2. Click "Generate Code"
3. Copy the code displayed or check email
4. Enter code in the Verify section
5. Click "Verify Code"

### Method 2: Using cURL

**Generate a code:**
```bash
curl -X POST http://localhost/xheymusic/api/generate-code.php \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "purpose": "signin"
  }'
```

**Verify the code:**
```bash
curl -X POST http://localhost/xheymusic/api/verify-code.php \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "purpose": "signin",
    "code": "123456"
  }'
```

### Method 3: Using JavaScript/Fetch

```javascript
// Generate code
async function generateCode(email, purpose) {
  const response = await fetch('/xheymusic/api/generate-code.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, purpose })
  });
  
  const result = await response.json();
  console.log(result);
  
  if (result.success) {
    console.log('Code sent! Expires in:', result.data.expires_in, 'seconds');
  }
}

// Verify code
async function verifyCode(email, purpose, code) {
  const response = await fetch('/xheymusic/api/verify-code.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, purpose, code })
  });
  
  const result = await response.json();
  
  if (result.success) {
    console.log('Code verified successfully!');
  } else {
    console.error(result.message);
  }
}
```

---

## 📊 API Endpoints Reference

### Generate Verification Code

**Endpoint:** `POST /api/generate-code.php`

**Request:**
```json
{
  "email": "user@example.com",
  "purpose": "signin"
}
```

**Success Response (200):**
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

**Error Response (400/404/409):**
```json
{
  "success": false,
  "message": "Error description here",
  "data": {}
}
```

---

### Verify Verification Code

**Endpoint:** `POST /api/verify-code.php`

**Request:**
```json
{
  "email": "user@example.com",
  "purpose": "signin",
  "code": "123456"
}
```

**Success Response (200):**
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

**Possible Errors:**
- **400** - Missing or invalid input
- **401** - Invalid code
- **404** - No verification request found
- **410** - Code expired

---

## 🔒 Security Features

✅ **Email Validation** - Validates email format  
✅ **Code Expiration** - 10-minute expiration by default  
✅ **Rate Limiting Ready** - Structure supports adding rate limiting  
✅ **Automatic Cleanup** - Expired codes are automatically deleted  
✅ **HTTPS Ready** - Full HTTPS support  
✅ **Input Validation** - All inputs sanitized and validated  
✅ **Error Logging** - Errors logged to `/register_debug.log`  

**Recommended additions for production:**
- Implement rate limiting (3 requests/hour per email)
- Enable HTTPS only
- Add CORS restrictions
- Monitor `/register_debug.log` for errors

---

## 🛠️ Integration with Sign Up/Sign In

The `verify.php` page is already set up to use the API. Users:

1. Sign in/up → Redirected to `verify.php`
2. Enter email and wait for code
3. Submit code → Verified through API
4. Redirected to home

**For frontend integration, use the fetch examples above**

---

## 📧 Email Customization

### Change Email Template

Edit the `buildEmailTemplate()` method in `EmailService.php`:

```php
private function buildEmailTemplate($code, $purpose) {
    // Customize HTML email here
    $title = ($purpose === 'signup') ? 'Welcome!' : 'Sign In';
    // ... modify HTML as needed
}
```

### Change Code Format

Generate different code formats in `generate-code.php`:

```php
// Current: 6-digit numeric (000000-999999)
$code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

// Alternative: Alphanumeric (e.g., ABC123)
$code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6);

// Alternative: 8-digit hex
$code = bin2hex(random_bytes(4));
```

---

## 📁 File Structure

```
xheymusic/
├── api/
│   ├── generate-code.php      ← Generate codes API
│   ├── verify-code.php        ← Verify codes API
│   └── test.html              ← Interactive tester
├── EmailService.php           ← Email service class
├── auth_lib.php               ← Database functions
├── verify.php                 ← Verification page
├── .env                       ← Configuration (create from .env.example)
├── .env.example               ← Configuration template
├── API_DOCUMENTATION.md       ← Full documentation
└── API_QUICKSTART.md          ← This file
```

---

## 🐛 Troubleshooting

### Email not being sent?

1. Check `.env` provider setting
2. Check `/register_debug.log` for errors
3. For Gmail: Make sure App Password is correct
4. For SendGrid/MailerSend: Verify API key

```bash
# View error log
tail -f register_debug.log
```

### "Code expired" error?

- Default expiration: 10 minutes
- Change in `.env`: `VERIFICATION_CODE_EXPIRY=900` (15 minutes)
- Change in code: Update `600` to `900` in `generate-code.php`

### API returns 500?

- Check database connection in `auth_lib.php`
- Ensure `xheymusic_verifications` table exists
- Check error log for details

### "Email already registered" on signup?

- User already has account
- Use "Sign In" purpose instead

---

## 📚 Full Documentation

For complete API documentation including:
- All error codes
- Security best practices
- Future enhancements
- Advanced configurations

See: `API_DOCUMENTATION.md`

---

## 💡 Tips

✅ Copy `.env.example` to `.env` first  
✅ Test with the interactive tester (`api/test.html`)  
✅ Check logs if issues occur  
✅ Use valid test emails  
✅ Default code expiry is 600 seconds (10 minutes)  
✅ Codes are automatically deleted after verification  

---

## Next Steps

1. **Copy `.env.example` to `.env`** and configure your email provider
2. **Test with `api/test.html`** using your preferred email provider
3. **Review `API_DOCUMENTATION.md`** for complete reference
4. **Integrate with your frontend** using the fetch examples
5. **Deploy to production** with HTTPS and rate limiting

---

## Support

For detailed documentation, see:
- `API_DOCUMENTATION.md` - Complete API reference
- `EmailService.php` - Email service documentation (in code comments)
- `api/generate-code.php` - Generate endpoint documentation
- `api/verify-code.php` - Verify endpoint documentation

---

**Created:** February 2026  
**Version:** 1.0  
**Status:** Ready for integration
