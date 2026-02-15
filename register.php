<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_lib.php';

$error = '';
$success = '';

// Handle Sign Up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signup') {
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email.';
    } elseif (!$username || strlen($username) < 2) {
        $error = 'Username must be at least 2 characters.';
    } elseif (!$password || strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if user exists
        $existing_user = get_user_by_email_db($email);
        if ($existing_user) {
            $error = 'Email already registered. Try signing in instead.';
        } else {
            // Create new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            if (create_user_db($email, $username, $hashed_password)) {
                // Generate verification code and send by email
                $code = strval(random_int(100000, 999999));
                $expires = time() + (10 * 60); // 10 minutes
                create_verification_db($email, $code, 'signup', $expires);
                send_verification_email($email, $code, 'signup');

                // Redirect user to verification page
                header('Location: verify.php?email=' . urlencode($email) . '&purpose=signup');
                exit;
            } else {
                $error = 'Failed to create account. Please try again.';
            }
        }
    }
}

// Handle Sign In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signin') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']) ? true : false;

    // Validation
    if (!$email) {
        $error = 'Please provide your email or username.';
    } elseif (strpos($email, '@') !== false && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (!$password) {
        $error = 'Password is required.';
    } else {
        // Verify user
        $user = get_user_by_identifier_db($email);
        if ($user && password_verify($password, $user['password'])) {
            // Instead of immediate sign-in, send a verification code to the user's email
            $code = strval(random_int(100000, 999999));
            $expires = time() + (10 * 60); // 10 minutes
            create_verification_db($user['email'], $code, 'signin', $expires);
            send_verification_email($user['email'], $code, 'signin');

            // Save pending remember preference and user email in session until verification
            $_SESSION['pending_remember'] = $remember_me ? 1 : 0;
            $_SESSION['pending_user_email'] = $user['email'];

            header('Location: verify.php?email=' . urlencode($user['email']) . '&purpose=signin');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

// If already signed in, redirect to home
if (isset($_SESSION['user'])) {
    header('Location: home.php');
    exit;
}

// Display error if there is one
if ($error) {
    $_SESSION['form_error'] = $error;
    // Redirect back to appropriate form based on action
    $action = $_POST['action'] ?? 'signin';
    if ($action === 'signup') {
        header('Location: sign up.php?error=' . urlencode($error));
    } else {
        header('Location: sign in.php?error=' . urlencode($error));
    }
    exit;
}

// Fallback: redirect to home if no action
header('Location: home.php');
exit;
?>
