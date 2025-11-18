Welcome to Laravel RBAC!

Hi {{ $user->first_name ?? $user->username }},

Welcome aboard! We're excited to have you join our Laravel RBAC platform. Your account has been successfully created and you're all set to get started.

Login to Your Account: {{ $loginUrl }}

Next Steps:

1. Complete Your Profile: Add your personal information and customize your account settings.
2. Explore the Dashboard: Familiarize yourself with the features and capabilities available to you.
3. Set Up Your Preferences: Configure notifications and other preferences to suit your needs.
4. Start Collaborating: Begin working with your team and exploring the platform's features.

Account Details:
- Email: {{ $user->email }}
- Username: {{ $user->username }}
- Login URL: {{ $loginUrl }}

If you have any questions or need assistance, please don't hesitate to reach out to our support team at {{ $supportEmail }}.

Best regards,
The Laravel RBAC Team

---
This email was sent to {{ $user->email }} because you recently registered for an account.
If you didn't create this account, please contact us immediately.
