<?php

namespace App\Mail;

use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $stage  one of '3-day' or '24-hour'
     */
    public function __construct(
        public Event $event,
        public Attendee $attendee,
        public string $stage,
    ) {}

    public function envelope(): Envelope
    {
        $when = $this->stage === '3-day' ? 'in 3 days' : 'in 24 hours';

        return new Envelope(
            subject: "Reminder: {$this->event->title()} starts {$when}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.event-reminder',
        );
    }
}
