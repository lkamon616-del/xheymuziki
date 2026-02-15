<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_lib.php';

// Simple page to accept verification code and activate session
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $code = trim($_POST['code'] ?? '');

    if (!$email || !$purpose || !$code) {
        $error = 'All fields are required.';
    } else {
        $row = get_verification_db($email, $purpose);
        if (!$row) {
            $error = 'No verification request found. Request a new code.';
        } else {
            if ($row['code'] !== $code) {
                $error = 'Invalid code.';
            } elseif (time() > (int)$row['expires_at']) {
                $error = 'Code expired. Please request a new code.';
            } else {
                // Verified
                delete_verification_db($row['id']);

                // Mark user session as authenticated
                $_SESSION['user'] = $email;

                // If signin flow requested remember, set token now
                if ($purpose === 'signin' && !empty($_SESSION['pending_user_email']) && $_SESSION['pending_user_email'] === $email) {
                    if (!empty($_SESSION['pending_remember'])) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60);
                        update_user_remember_token_db($email, $token, $expiry);
                        setcookie('remember_token', $token, $expiry, '/', '', false, true);
                        setcookie('remember_email', $email, $expiry, '/', '', false, true);
                    }
                }

                // Clean pending flags
                unset($_SESSION['pending_remember']);
                unset($_SESSION['pending_user_email']);

                header('Location: home.php');
                exit;
            }
        }
    }
}

// Allow passing email & purpose via GET to pre-fill form
$emailPrefill = htmlspecialchars($_GET['email'] ?? ($_SESSION['pending_user_email'] ?? ''));
$purposePrefill = htmlspecialchars($_GET['purpose'] ?? 'signin');
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .verify-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .verify-card {
            background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.01));
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 16px;
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.6);
            backdrop-filter: blur(10px);
        }

        .verify-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .verify-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .verify-header p {
            color: var(--muted);
            font-size: 0.95rem;
            margin: 0;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.6rem;
            color: var(--text);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(255,255,255,0.04);
            border: 1.5px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            color: var(--text);
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            background: rgba(255,255,255,0.08);
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(255, 0, 140, 0.1);
        }

        .form-group input::placeholder {
            color: rgba(237,240,242,0.4);
        }

        .verify-form {
            margin-top: 2rem;
        }

        .submit-btn {
            width: 100%;
            padding: 0.85rem;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            color: #000;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 1.5rem;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(255, 0, 140, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .error-message {
            background: linear-gradient(135deg, rgba(255, 68, 68, 0.15), rgba(255, 0, 140, 0.1));
            border: 1px solid rgba(255, 68, 68, 0.3);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            color: #ff6b6b;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .error-message::before {
            content: "⚠";
            font-size: 1.2rem;
        }

        .success-message {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.15), rgba(0, 240, 255, 0.1));
            border: 1px solid rgba(76, 175, 80, 0.3);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            color: #76ff03;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .success-message::before {
            content: "✓";
            font-size: 1.2rem;
        }

        .helper-text {
            text-align: center;
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 1.5rem;
            line-height: 1.5;
        }

        .helper-text a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .helper-text a:hover {
            color: var(--accent-2);
        }

        @media (max-width: 480px) {
            .verify-card {
                padding: 1.75rem;
            }

            .verify-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <div class="verify-card">
            <div class="verify-header">
                <h1>Verify Your Code</h1>
                <p>Enter the verification code sent to your email</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="post" class="verify-form">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email"
                        name="email" 
                        value="<?php echo $emailPrefill; ?>" 
                        placeholder="Enter your email"
                        required>
                </div>

                <div class="form-group">
                    <label for="purpose">Purpose</label>
                    <select id="purpose" name="purpose" required>
                        <option value="signin" <?php echo $purposePrefill === 'signin' ? 'selected' : ''; ?>>Sign In</option>
                        <option value="signup" <?php echo $purposePrefill === 'signup' ? 'selected' : ''; ?>>Sign Up</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="code">Verification Code</label>
                    <input 
                        type="text" 
                        id="code"
                        name="code" 
                        placeholder="Enter the 6-digit code"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        required>
                </div>

                <button type="submit" class="submit-btn">Verify Code</button>
            </form>

            <div class="helper-text">
                <p>Didn't receive a code?<br>
                Try <a href="sign in.php">signing in</a> or <a href="sign up.php">signing up</a> again to resend.</p>
            </div>
        </div>
    </div>
</body>
</html>
