# Frontend Integration Guide

This guide shows how to integrate the verification API with your sign up and sign in forms.

---

## 1. Basic Integration (Simple Approach)

### Add This Script to Your Form Pages

Add this to the bottom of your `sign_up.php` and `sign_in.php` (before closing `</body>`):

```html
<script>
// Verification API helper functions
const VerificationAPI = {
  API_BASE: '/xheymusic/api',
  
  // Generate verification code
  async generateCode(email, purpose) {
    try {
      const response = await fetch(`${this.API_BASE}/generate-code.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, purpose })
      });
      
      const result = await response.json();
      
      if (!response.ok) {
        throw new Error(result.message || 'Failed to generate code');
      }
      
      return result;
    } catch (error) {
      console.error('Generate code error:', error);
      throw error;
    }
  },
  
  // Verify code
  async verifyCode(email, purpose, code) {
    try {
      const response = await fetch(`${this.API_BASE}/verify-code.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, purpose, code })
      });
      
      const result = await response.json();
      
      if (!response.ok) {
        throw new Error(result.message || 'Failed to verify code');
      }
      
      return result;
    } catch (error) {
      console.error('Verify code error:', error);
      throw error;
    }
  }
};

// Example usage in form submission:
async function handleSignUp(event) {
  event.preventDefault();
  
  const email = document.getElementById('email').value;
  const purpose = 'signup';
  
  try {
    // Generate code
    const genResult = await VerificationAPI.generateCode(email, purpose);
    
    if (genResult.success) {
      alert(`Code sent to ${email}`);
      
      // Show code input field
      document.getElementById('code-section').style.display = 'block';
      
      // Handle code submission
      const code = prompt('Enter the 6-digit code:');
      const verifyResult = await VerificationAPI.verifyCode(email, purpose, code);
      
      if (verifyResult.success) {
        alert('Email verified! Proceeding...');
        // Continue with signup
      }
    }
  } catch (error) {
    alert('Error: ' + error.message);
  }
}
</script>
```

---

## 2. Advanced Integration (Recommended)

### Complete Multi-Step Form with Verification

```html
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sign Up with Verification</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-step { display: none; }
        .form-step.active { display: block; }
        .progress-bar { display: flex; gap: 1rem; margin-bottom: 2rem; }
        .progress-step { flex: 1; height: 4px; background: rgba(255,255,255,0.1); border-radius: 2px; }
        .progress-step.active { background: #ff008c; }
        .button-group { display: flex; gap: 1rem; }
        .button-group button { flex: 1; }
    </style>
</head>
<body>
    <div class="verify-card">
        <div class="progress-bar">
            <div class="progress-step active" id="step1-progress"></div>
            <div class="progress-step" id="step2-progress"></div>
            <div class="progress-step" id="step3-progress"></div>
        </div>
        
        <!-- Step 1: Email Verification -->
        <div class="form-step active" id="step1">
            <div class="verify-header">
                <h1>Verify Your Email</h1>
                <p>Step 1 of 3</p>
            </div>
            <form id="email-form" onsubmit="handleVerifyEmail(event)">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="your@email.com"
                        required>
                </div>
                <div id="email-message"></div>
                <button type="submit" class="submit-btn">Send Code</button>
            </form>
        </div>
        
        <!-- Step 2: Code Verification -->
        <div class="form-step" id="step2">
            <div class="verify-header">
                <h1>Enter Verification Code</h1>
                <p>Step 2 of 3 - Code sent to <span id="display-email"></span></p>
            </div>
            <form id="code-form" onsubmit="handleVerifyCode(event)">
                <div class="form-group">
                    <label for="code">6-Digit Code</label>
                    <input 
                        type="text" 
                        id="code" 
                        name="code" 
                        placeholder="000000"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        autocomplete="off"
                        required>
                </div>
                <div id="code-timer" style="text-align: center; color: var(--muted); margin-bottom: 1rem;"></div>
                <div id="code-message"></div>
                <button type="submit" class="submit-btn">Verify Code</button>
                <button type="button" class="submit-btn" style="background: rgba(255,255,255,0.1); color: var(--text); margin-top: 0.5rem;" onclick="goBackToEmail()">Back</button>
            </form>
        </div>
        
        <!-- Step 3: Create Account -->
        <div class="form-step" id="step3">
            <div class="verify-header">
                <h1>Complete Your Profile</h1>
                <p>Step 3 of 3</p>
            </div>
            <form id="signup-form" onsubmit="handleSignUp(event)">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Choose a username"
                        required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="At least 8 characters"
                        minlength="8"
                        required>
                </div>
                <div class="form-group">
                    <label for="confirm-password">Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm-password" 
                        name="confirm-password" 
                        placeholder="Confirm your password"
                        required>
                </div>
                <div id="signup-message"></div>
                <button type="submit" class="submit-btn">Create Account</button>
            </form>
        </div>
    </div>
    
    <script>
        // Configuration
        const API_BASE = '/xheymusic/api';
        let userEmail = '';
        let codeExpireTime = 0;
        let timerInterval = null;
        
        // Verification API
        const VerificationAPI = {
          async generateCode(email, purpose) {
            const response = await fetch(`${API_BASE}/generate-code.php`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ email, purpose })
            });
            return response.json();
          },
          
          async verifyCode(email, purpose, code) {
            const response = await fetch(`${API_BASE}/verify-code.php`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ email, purpose, code })
            });
            return response.json();
          }
        };
        
        // Step 1: Handle email verification request
        async function handleVerifyEmail(event) {
          event.preventDefault();
          
          userEmail = document.getElementById('email').value.trim();
          const messageDiv = document.getElementById('email-message');
          const submitBtn = event.target.querySelector('button[type="submit"]');
          
          // Clear previous messages
          messageDiv.innerHTML = '';
          submitBtn.disabled = true;
          submitBtn.textContent = 'Sending...';
          
          try {
            const result = await VerificationAPI.generateCode(userEmail, 'signup');
            
            if (result.success) {
              // Move to step 2
              showStep(2);
              document.getElementById('display-email').textContent = userEmail;
              
              // Start countdown timer
              codeExpireTime = Date.now() + (result.data.expires_in * 1000);
              startTimer();
            } else {
              showMessage(messageDiv, result.message, 'error');
            }
          } catch (error) {
            showMessage(messageDiv, 'Network error: ' + error.message, 'error');
          } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Send Code';
          }
        }
        
        // Step 2: Handle code verification
        async function handleVerifyCode(event) {
          event.preventDefault();
          
          const code = document.getElementById('code').value.trim();
          const messageDiv = document.getElementById('code-message');
          const submitBtn = event.target.querySelector('button[type="submit"]');
          
          messageDiv.innerHTML = '';
          submitBtn.disabled = true;
          submitBtn.textContent = 'Verifying...';
          
          try {
            const result = await VerificationAPI.verifyCode(userEmail, 'signup', code);
            
            if (result.success) {
              // Move to step 3
              clearInterval(timerInterval);
              showStep(3);
            } else {
              showMessage(messageDiv, result.message, 'error');
            }
          } catch (error) {
            showMessage(messageDiv, 'Network error: ' + error.message, 'error');
          } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Verify Code';
          }
        }
        
        // Step 3: Handle account creation
        async function handleSignUp(event) {
          event.preventDefault();
          
          const username = document.getElementById('username').value.trim();
          const password = document.getElementById('password').value;
          const confirmPassword = document.getElementById('confirm-password').value;
          const messageDiv = document.getElementById('signup-message');
          const submitBtn = event.target.querySelector('button[type="submit"]');
          
          // Validate passwords match
          if (password !== confirmPassword) {
            showMessage(messageDiv, 'Passwords do not match', 'error');
            return;
          }
          
          submitBtn.disabled = true;
          submitBtn.textContent = 'Creating Account...';
          
          try {
            // Send signup data to your backend
            const response = await fetch('/xheymusic/register.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({
                email: userEmail,
                username: username,
                password: password,
                verified: true
              })
            });
            
            const result = await response.json();
            
            if (result.success || response.ok) {
              showMessage(messageDiv, 'Account created successfully! Redirecting...', 'success');
              setTimeout(() => window.location.href = '/xheymusic/home.php', 1500);
            } else {
              showMessage(messageDiv, result.message || 'Failed to create account', 'error');
            }
          } catch (error) {
            showMessage(messageDiv, 'Network error: ' + error.message, 'error');
          } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Account';
          }
        }
        
        // Helper functions
        function showStep(stepNumber) {
          document.querySelectorAll('.form-step').forEach((el, idx) => {
            el.classList.toggle('active', idx + 1 === stepNumber);
          });
          
          document.querySelectorAll('.progress-step').forEach((el, idx) => {
            el.classList.toggle('active', idx < stepNumber);
          });
        }
        
        function goBackToEmail() {
          clearInterval(timerInterval);
          showStep(1);
          document.getElementById('email-form').reset();
        }
        
        function startTimer() {
          const timerDiv = document.getElementById('code-timer');
          
          timerInterval = setInterval(() => {
            const remaining = Math.max(0, Math.ceil((codeExpireTime - Date.now()) / 1000));
            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;
            
            timerDiv.textContent = `Code expires in ${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (remaining === 0) {
              clearInterval(timerInterval);
              goBackToEmail();
              alert('Code expired. Please request a new one.');
            }
          }, 1000);
        }
        
        function showMessage(element, message, type) {
          element.innerHTML = `<div class="${type === 'error' ? 'error-message' : 'success-message'}">${message}</div>`;
        }
    </script>
</body>
</html>
```

---

## 3. Minimal Integration (Just the Script)

If you want to add verification to your existing form with minimal changes:

```html
<!-- Add to your form submission handler -->
<script>
async function submitSignUpForm(emailValue) {
  // Step 1: Generate code
  const genResponse = await fetch('/xheymusic/api/generate-code.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: emailValue, purpose: 'signup' })
  });
  
  if (!genResponse.ok) {
    alert('Failed to generate code');
    return;
  }
  
  const genResult = await genResponse.json();
  
  if (genResult.success) {
    // Redirect to verify page with email pre-filled
    window.location.href = `/xheymusic/verify.php?email=${encodeURIComponent(emailValue)}&purpose=signup`;
  } else {
    alert('Error: ' + genResult.message);
  }
}
</script>
```

---

## 4. Handle Backend (PHP Integration)

After code is verified, handle account creation in PHP:

```php
<?php
// In your register.php or signup handler

require_once __DIR__ . '/auth_lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $email = trim($input['email'] ?? '');
    $username = trim($input['username'] ?? '');
    $password = trim($input['password'] ?? '');
    
    // Verify code was already verified (confirmed in frontend)
    if (!empty($input['verified'])) {
        // Create user account
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        if (create_user_db($email, $username, $hashed_password)) {
            echo json_encode([
                'success' => true,
                'message' => 'Account created successfully',
                'redirect' => '/xheymusic/home.php'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to create account'
            ]);
        }
    }
}
?>
```

---

## 5. Error Handling Best Practices

```javascript
const API = '/xheymusic/api';

async function handleAPIError(response, result) {
  switch (response.status) {
    case 400:
      return 'Invalid input. Please check your data.';
    case 404:
      return 'Email not found. Please sign up first.';
    case 409:
      return 'Email already registered. Please sign in.';
    case 410:
      return 'Code expired. Please request a new one.';
    case 429:
      return 'Too many attempts. Please wait before trying again.';
    case 500:
      return 'Server error. Please try again later.';
    default:
      return result.message || 'An error occurred.';
  }
}
```

---

## 6. Styling Recommendations

```css
/* Verification form styles */
.verification-step {
  animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Code input with auto-focus next */
#code {
  font-size: 1.5rem;
  letter-spacing: 0.5rem;
  font-family: monospace;
  font-weight: bold;
}

/* Progress indicator */
.progress-step {
  transition: all 0.3s ease;
}

.progress-step.active {
  box-shadow: 0 0 0 3px rgba(255, 0, 140, 0.2);
}
```

---

## Testing the Integration

1. Copy one of the examples above
2. Update the API_BASE path to match your installation
3. Test with the interactive tester: `http://localhost/xheymusic/api/test.html`
4. Check browser console for errors: `F12 → Console`
5. Check server logs: `/register_debug.log`

---

## Common Issues

**Issue:** API returns 404  
**Solution:** Check API path and ensure files are in `/api/` folder

**Issue:** CORS errors  
**Solution:** The API allows all origins. Check browser console for details.

**Issue:** Email not received  
**Solution:** Check `.env` configuration and `/register_debug.log`

**Issue:** Code not working  
**Solution:** Ensure email and purpose match between generate and verify calls

---

## Next Steps

1. Copy `.env.example` to `.env` and configure email
2. Test APIs with `api/test.html`
3. Choose integration method (basic, advanced, or minimal)
4. Implement in your forms
5. Test thoroughly before going live
