// Global helper for generic email sending
if (!function_exists('send_email')) {
    function send_email($to, $subject, $body) {
        $service = new EmailService(EmailService::PROVIDER_MAILGUN);
        return $service->send([
            'to' => $to,
            'subject' => $subject,
            'html' => nl2br($body),
            'text' => $body
        ]);
    }
}
<?php
/**
 * Email Service Handler
 * 
 * Supports multiple email providers:
 * - PHP mail (default)
 * - SMTP
 * - SendGrid
 * - MailerSend
 * - Mailgun
 * 
 * Configuration in .env or define constants
 */

class EmailService {
    private $provider;
    private $config;
    private $debug_log_path;

    const PROVIDER_PHP_MAIL = 'php_mail';
    const PROVIDER_SMTP = 'smtp';
    const PROVIDER_SENDGRID = 'sendgrid';
    const PROVIDER_MAILERSEND = 'mailersend';
    const PROVIDER_MAILGUN = 'mailgun';

    public function __construct($provider = null, $config = []) {
        $this->debug_log_path = __DIR__ . '/../register_debug.log';
        
        // Default to PHP mail
        $this->provider = $provider ?? self::PROVIDER_PHP_MAIL;
        $this->config = $config;

        // Load from environment if available
        $this->loadEnvConfig();
    }

    private function loadEnvConfig() {
        // Try to load .env file if it exists
        $env_file = __DIR__ . '/../.env';
        if (file_exists($env_file)) {
            $env_vars = parse_ini_file($env_file);
            if ($env_vars) {
                $this->config = array_merge($this->config, $env_vars);
                if (isset($this->config['EMAIL_PROVIDER'])) {
                    $this->provider = $this->config['EMAIL_PROVIDER'];
                }
            }
        }
    }

    /**
     * Send verification email
     * 
     * @param string $recipient_email
     * @param string $code
     * @param string $purpose 'signin' or 'signup'
     * @return bool
     */
    public function sendVerificationEmail($recipient_email, $code, $purpose) {
        $subject = ($purpose === 'signup') 
            ? 'Your XHEYmusic Signup Verification Code' 
            : 'Your XHEYmusic Sign In Verification Code';

        $html_body = $this->buildEmailTemplate($code, $purpose);
        $text_body = "Your verification code is: $code\n\nThis code expires in 10 minutes.\n\nIf you didn't request this code, you can safely ignore this email.";

        return $this->send([
            'to' => $recipient_email,
            'subject' => $subject,
            'html' => $html_body,
            'text' => $text_body
        ]);
    }

    /**
     * Send generic email
     */
    public function send($message) {
        try {
            switch ($this->provider) {
                case self::PROVIDER_SENDGRID:
                    return $this->sendViadGrid($message);
                case self::PROVIDER_MAILERSEND:
                    return $this->sendViaMailerSend($message);
                case self::PROVIDER_MAILGUN:
                    return $this->sendViaMailgun($message);
                case self::PROVIDER_SMTP:
                    return $this->sendViaSMTP($message);
                default:
                    return $this->sendViaPhpMail($message);
            }
        } catch (Exception $e) {
            $this->logError("Send error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send via PHP mail function (default)
     */
    private function sendViaPhpMail($message) {
        $to = $message['to'];
        $subject = $message['subject'];
        $body = $message['html'] ?? $message['text'];

        $headers = [
            'From' => $this->config['FROM_EMAIL'] ?? 'noreply@xheymusic.local',
            'Reply-To' => $this->config['REPLY_TO_EMAIL'] ?? 'support@xheymusic.local',
            'Content-Type' => "text/html; charset=UTF-8",
            'X-Mailer' => 'XHEYmusic/1.0'
        ];

        $header_string = $this->formatHeaders($headers);

        $sent = @mail($to, $subject, $body, $header_string);

        if (!$sent) {
            $this->logError("PHP mail failed for: $to");
        }

        return $sent;
    }

    /**
     * Send via SMTP (requires PHPMailer or similar)
     */
    private function sendViaSMTP($message) {
        // Check if PHPMailer is available
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $this->logError('PHPMailer not installed. Install via: composer require phpmailer/phpmailer');
            return $this->sendViaPhpMail($message); // Fallback to PHP mail
        }

        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            $mailer->isSMTP();
            $mailer->Host = $this->config['SMTP_HOST'] ?? 'localhost';
            $mailer->Port = (int)($this->config['SMTP_PORT'] ?? 587);
            $mailer->SMTPAuth = !empty($this->config['SMTP_USER']);

            if ($mailer->SMTPAuth) {
                $mailer->Username = $this->config['SMTP_USER'];
                $mailer->Password = $this->config['SMTP_PASS'];
            }

            $mailer->SMTPSecure = $this->config['SMTP_SECURE'] ?? 'tls';
            $mailer->setFrom($this->config['FROM_EMAIL'] ?? 'noreply@xheymusic.local');
            $mailer->addAddress($message['to']);
            $mailer->Subject = $message['subject'];
            $mailer->isHTML(true);
            $mailer->Body = $message['html'] ?? htmlspecialchars($message['text']);
            $mailer->AltBody = $message['text'] ?? strip_tags($message['html']);

            return $mailer->send();
        } catch (Exception $e) {
            $this->logError("SMTP error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send via SendGrid API
     */
    private function sendViaSendGrid($message) {
        $api_key = $this->config['SENDGRID_API_KEY'] ?? null;

        if (!$api_key) {
            $this->logError('SendGrid API key not configured');
            return false;
        }

        $url = 'https://api.sendgrid.com/v3/mail/send';

        $payload = [
            'personalizations' => [[
                'to' => [['email' => $message['to']]],
                'subject' => $message['subject']
            ]],
            'from' => [
                'email' => $this->config['FROM_EMAIL'] ?? 'noreply@xheymusic.sendgrid.net'
            ],
            'content' => [
                [
                    'type' => 'text/html',
                    'value' => $message['html'] ?? htmlspecialchars($message['text'])
                ]
            ]
        ];

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Authorization: Bearer ' . $api_key,
                    'Content-Type: application/json'
                ],
                'content' => json_encode($payload),
                'ignore_errors' => true
            ]
        ]);

        $response = @file_get_contents($url, false, $context);
        $success = (strpos($http_response_header[0] ?? '', '202') !== false);

        if (!$success) {
            $this->logError('SendGrid API failed: ' . ($response ?: 'Unknown error'));
        }

        return $success;
    }

    /**
     * Send via MailerSend API
     */
    private function sendViaMailerSend($message) {
        $api_key = $this->config['MAILERSEND_API_KEY'] ?? null;

        if (!$api_key) {
            $this->logError('MailerSend API key not configured');
            return false;
        }

        $url = 'https://api.mailersend.com/v1/email';

        $payload = [
            'from' => [
                'email' => $this->config['FROM_EMAIL'] ?? 'noreply@xheymusic.mailersend.net'
            ],
            'to' => [[
                'email' => $message['to']
            ]],
            'subject' => $message['subject'],
            'html' => $message['html'] ?? htmlspecialchars($message['text']),
            'text' => $message['text'] ?? strip_tags($message['html'])
        ];

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Authorization: Bearer ' . $api_key,
                    'Content-Type: application/json',
                    'X-Requested-With: XMLHttpRequest'
                ],
                'content' => json_encode($payload),
                'ignore_errors' => true
            ]
        ]);

        $response = @file_get_contents($url, false, $context);
        $success = (strpos($http_response_header[0] ?? '', '202') !== false);

        if (!$success) {
            $this->logError('MailerSend API failed: ' . ($response ?: 'Unknown error'));
        }

        return $success;
    }

    /**
     * Send via Mailgun API
     */
    private function sendViaMailgun($message) {
        $api_key = $this->config['MAILGUN_API_KEY'] ?? null;
        $domain = $this->config['MAILGUN_DOMAIN'] ?? null;

        if (!$api_key || !$domain) {
            $this->logError('Mailgun API key or domain not configured');
            return false;
        }

        $url = "https://api.mailgun.net/v3/{$domain}/messages";
        $from_email = $this->config['FROM_EMAIL'] ?? "noreply@{$domain}";

        $post_data = [
            'from' => $from_email,
            'to' => $message['to'],
            'subject' => $message['subject'],
            'html' => $message['html'] ?? htmlspecialchars($message['text']),
            'text' => $message['text'] ?? strip_tags($message['html'])
        ];

        // Build form data
        $post_string = http_build_query($post_data);

        // Create Basic Auth header
        $auth = base64_encode("api:{$api_key}");

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Authorization: Basic ' . $auth,
                    'Content-Type: application/x-www-form-urlencoded',
                    'Content-Length: ' . strlen($post_string)
                ],
                'content' => $post_string,
                'ignore_errors' => true
            ]
        ]);

        $response = @file_get_contents($url, false, $context);
        $success = (strpos($http_response_header[0] ?? '', '200') !== false);

        if (!$success) {
            $this->logError('Mailgun API failed: ' . ($response ?: 'Unknown error'));
        }

        return $success;
    }

    /**
     * Build HTML email template
     */
    private function buildEmailTemplate($code, $purpose) {
        $title = ($purpose === 'signup') ? 'Welcome to XHEYmusic!' : 'Sign In to XHEYmusic';
        $message = ($purpose === 'signup') 
            ? 'Verify your email to complete your signup'
            : 'Use this code to sign in to your account';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>$title</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #0b0b0f;
            color: #edf0f2;
        }
        .container {
            max-width: 500px;
            margin: 20px auto;
            background: #1a1a1f;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .header {
            background: linear-gradient(135deg, #ff008c, #00f0ff);
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            color: #000;
            font-weight: 700;
        }
        .content {
            padding: 30px 20px;
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 15px;
            color: #edf0f2;
        }
        .message {
            font-size: 14px;
            color: #9aa0a6;
            margin-bottom: 30px;
            line-height: 1.5;
        }
        .code-box {
            background: rgba(255, 0, 140, 0.1);
            border: 2px solid #ff008c;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 30px 0;
        }
        .code {
            font-size: 32px;
            font-weight: 700;
            color: #ff008c;
            letter-spacing: 4px;
            font-family: 'Courier New', monospace;
        }
        .expiry {
            font-size: 13px;
            color: #9aa0a6;
            margin-top: 15px;
            font-style: italic;
        }
        .footer {
            background: rgba(255, 255, 255, 0.02);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding: 20px;
            font-size: 12px;
            color: #9aa0a6;
            text-align: center;
        }
        .footer a {
            color: #ff008c;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>XHEYmusic</h1>
        </div>
        <div class="content">
            <div class="greeting">Hi there!</div>
            <div class="message">
                $message. Your verification code is below. Enter this code to proceed.
            </div>
            <div class="code-box">
                <div class="code">$code</div>
                <div class="expiry">This code expires in 10 minutes</div>
            </div>
            <div class="message">
                If you didn't request this code, you can safely ignore this email. Your account won't be affected.
            </div>
        </div>
        <div class="footer">
            <p>© 2026 XHEYmusic. All rights reserved.<br>
            If you need help, contact <a href="mailto:support@xheymusic.local">support@xheymusic.local</a></p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    private function formatHeaders($headers) {
        $header_array = [];
        foreach ($headers as $key => $value) {
            $header_array[] = "$key: $value";
        }
        return implode("\r\n", $header_array);
    }

    private function logError($message) {
        file_put_contents(
            $this->debug_log_path,
            date('c') . " [EmailService] $message" . PHP_EOL,
            FILE_APPEND
        );
    }
}
