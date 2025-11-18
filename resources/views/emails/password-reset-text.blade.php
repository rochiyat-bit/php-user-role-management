Password Reset Request

Hi {{ $user->first_name ?? $user->username }},

You recently requested to reset your password for your Laravel RBAC account. Use the link below to reset it.

Reset Your Password: {{ $resetUrl }}

IMPORTANT: This password reset link will expire in {{ $expirationMinutes }} minutes ({{ $expirationTime }}).

Security Notice:
- Never share this reset link with anyone
- If you didn't request this reset, please ignore this email
- Your password will remain unchanged if you don't use the reset link
- Consider using a strong, unique password for your account

Didn't request this?
If you didn't request a password reset, you can safely ignore this email. Someone may have entered your email address by mistake.

For security reasons, we recommend:
- Using a password manager to generate and store strong passwords
- Never reusing passwords across different websites
- Enabling two-factor authentication when available

If you have any concerns about your account security, please contact us immediately at {{ $supportEmail }}.

Best regards,
The Laravel RBAC Team

---
This email was sent to {{ $user->email }} in response to a password reset request.
If you did not request this reset, please contact our support team immediately.
