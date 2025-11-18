<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .content {
            background: #f9fafb;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: #f5576c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
            font-weight: bold;
        }
        .alert {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .security-notice {
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 14px;
        }
        .token-box {
            background: white;
            padding: 15px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 14px;
            word-break: break-all;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Password Reset Request</h1>
    </div>

    <div class="content">
        <p>Hi {{ $user->first_name ?? $user->username }},</p>

        <p>You recently requested to reset your password for your Laravel RBAC account. Click the button below to reset it.</p>

        <div style="text-align: center;">
            <a href="{{ $resetUrl }}" class="button">Reset Your Password</a>
        </div>

        <div class="alert">
            <strong>⏰ Important:</strong> This password reset link will expire in <strong>{{ $expirationMinutes }} minutes</strong> ({{ $expirationTime }}).
        </div>

        <p>If the button above doesn't work, copy and paste the following URL into your browser:</p>
        <div class="token-box">
            {{ $resetUrl }}
        </div>

        <div class="security-notice">
            <h4 style="margin-top: 0;">Security Notice:</h4>
            <ul style="margin-bottom: 0; padding-left: 20px;">
                <li>Never share this reset link with anyone</li>
                <li>If you didn't request this reset, please ignore this email</li>
                <li>Your password will remain unchanged if you don't click the reset link</li>
                <li>Consider using a strong, unique password for your account</li>
            </ul>
        </div>

        <p><strong>Didn't request this?</strong><br>
        If you didn't request a password reset, you can safely ignore this email. Someone may have entered your email address by mistake.</p>

        <p>For security reasons, we recommend:</p>
        <ul>
            <li>Using a password manager to generate and store strong passwords</li>
            <li>Never reusing passwords across different websites</li>
            <li>Enabling two-factor authentication when available</li>
        </ul>

        <p>If you have any concerns about your account security, please contact us immediately at <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.</p>

        <p>Best regards,<br>
        The Laravel RBAC Team</p>
    </div>

    <div class="footer">
        <p>This email was sent to {{ $user->email }} in response to a password reset request.</p>
        <p>If you did not request this reset, please contact our support team immediately.</p>
    </div>
</body>
</html>
