<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Password Reset Email Mailable
 *
 * Sends a password reset email with a secure token link to users
 * who have requested to reset their password.
 */
class PasswordResetEmail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * Create a new message instance.
     *
     * @param \App\Models\User $user The user requesting password reset
     * @param string $token The password reset token
     * @param int $expirationMinutes Number of minutes until the token expires
     */
    public function __construct(
        public User $user,
        public string $token,
        public int $expirationMinutes = 60
    ) {
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address', 'noreply@example.com'),
                config('mail.from.name', 'Laravel RBAC')
            ),
            subject: 'Reset Your Password',
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content(): Content
    {
        // Build the password reset URL
        $frontendUrl = config('app.frontend_url', config('app.url'));
        $resetUrl = "{$frontendUrl}/reset-password?token={$this->token}&email={$this->user->email}";

        return new Content(
            view: 'emails.password-reset',
            text: 'emails.password-reset-text',
            with: [
                'user' => $this->user,
                'token' => $this->token,
                'resetUrl' => $resetUrl,
                'expirationMinutes' => $this->expirationMinutes,
                'expirationTime' => now()->addMinutes($this->expirationMinutes)->format('F j, Y g:i A'),
                'supportEmail' => config('mail.support.address', 'support@example.com'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
