<?php
// forgot_password.php
require 'connect.php';
require 'EmailService.php'; // Assumes Mailgun integration is here

$pdo = pdo_connect();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo 'Invalid email address.';
        exit;
    }
    // Check if user exists in xheymusic_users
    $stmt = $pdo->prepare('SELECT * FROM xheymusic_users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) {
        // Do not reveal if user exists
        echo 'If your email is registered, you will receive a reset link.';
        exit;
    }
    // Generate token
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
    // Create password_resets table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_email),
        INDEX(token)
    )");
    $stmt = $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)');
    $stmt->execute([$email, password_hash($token, PASSWORD_DEFAULT), $expires]);
    // Send email
    $resetLink = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/reset_password.php?token=' . urlencode($token) . '&email=' . urlencode($email);
    $subject = 'Password Reset Request';
    $body = "Click the link to reset your password: $resetLink\nThis link expires in 1 hour.";
    send_email($email, $subject, $body); // Implemented in EmailService.php
    echo 'If your email is registered, you will receive a reset link.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
</head>
<body>
    <h2>Forgot Password</h2>
    <form method="POST">
        <label>Email: <input type="email" name="email" required></label>
        <button type="submit">Send Reset Link</button>
    </form>
</body>
</html>