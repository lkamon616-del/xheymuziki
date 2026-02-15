<?php
// reset_password.php
require 'connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $email = $_GET['email'] ?? '';
    $token = $_GET['token'] ?? '';
    // Show reset form if token and email are present
    if (!$email || !$token) {
        echo 'Invalid reset link.';
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head><meta charset="UTF-8"><title>Reset Password</title></head>
    <body>
        <h2>Reset Password</h2>
        <form method="POST">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <label>New Password: <input type="password" name="password" required></label>
            <button type="submit">Update Password</button>
        </form>
    </body>
    </html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!$email || !$token || !$password) {
        echo 'Invalid request.';
        exit;
    }
    // Find the latest valid reset token
    $stmt = $pdo->prepare('SELECT * FROM password_resets WHERE user_email = ? ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($token, $row['token']) || strtotime($row['expires_at']) < time()) {
        echo 'Invalid or expired token.';
        exit;
    }
    // Update user password
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $email]);
    // Delete all reset tokens for this user
    $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_email = ?');
    $stmt->execute([$email]);
    echo 'Password updated successfully. You may now <a href="sign in.php">sign in</a>.';
    exit;
}
