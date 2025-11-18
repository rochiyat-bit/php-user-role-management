<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Laravel RBAC</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .steps {
            background: white;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .steps ol {
            padding-left: 20px;
        }
        .steps li {
            margin: 10px 0;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome to Laravel RBAC!</h1>
    </div>

    <div class="content">
        <p>Hi {{ $user->first_name ?? $user->username }},</p>

        <p>Welcome aboard! We're excited to have you join our Laravel RBAC platform. Your account has been successfully created and you're all set to get started.</p>

        <div style="text-align: center;">
            <a href="{{ $loginUrl }}" class="button">Login to Your Account</a>
        </div>

        <div class="steps">
            <h3>Next Steps:</h3>
            <ol>
                <li><strong>Complete Your Profile:</strong> Add your personal information and customize your account settings.</li>
                <li><strong>Explore the Dashboard:</strong> Familiarize yourself with the features and capabilities available to you.</li>
                <li><strong>Set Up Your Preferences:</strong> Configure notifications and other preferences to suit your needs.</li>
                <li><strong>Start Collaborating:</strong> Begin working with your team and exploring the platform's features.</li>
            </ol>
        </div>

        <h3>Account Details:</h3>
        <ul>
            <li><strong>Email:</strong> {{ $user->email }}</li>
            <li><strong>Username:</strong> {{ $user->username }}</li>
            <li><strong>Login URL:</strong> <a href="{{ $loginUrl }}">{{ $loginUrl }}</a></li>
        </ul>

        <p>If you have any questions or need assistance, please don't hesitate to reach out to our support team at <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.</p>

        <p>Best regards,<br>
        The Laravel RBAC Team</p>
    </div>

    <div class="footer">
        <p>This email was sent to {{ $user->email }} because you recently registered for an account.</p>
        <p>If you didn't create this account, please contact us immediately.</p>
    </div>
</body>
</html>
