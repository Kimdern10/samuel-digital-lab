<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use SensitiveParameter;

/**
 * Invites a client to their portal with the password for their first login. Sent straight away (no queue).
 */
class ClientInvited extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public User $client, #[SensitiveParameter] public string $password) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your '.Setting::get('business_name').' client account',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.client-invited',
            with: [
                'businessName' => Setting::get('business_name'),
                'loginUrl' => route('login'),
                'days' => User::TEMPORARY_PASSWORD_DAYS,
            ],
        );
    }
}
