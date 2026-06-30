<?php

namespace App\Console\Commands;

use App\Mail\EventReminder;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

#[Signature('events:send-reminders')]
#[Description('Email attendees a 3-day and 24-hour reminder as their event approaches.')]
class SendEventReminders extends Command
{
    /**
     * Stage => [offset in days, attendee column tracking whether this stage was sent].
     *
     * @var array<string, array{0: int, 1: string}>
     */
    private const STAGES = [
        '3-day' => [3, 'reminder_3d_sent_at'],
        '24-hour' => [1, 'reminder_24h_sent_at'],
    ];

    public function handle(): int
    {
        foreach (self::STAGES as $stage => [$days, $column]) {
            $this->sendForStage($stage, $days, $column);
        }

        return self::SUCCESS;
    }

    private function sendForStage(string $stage, int $days, string $column): void
    {
        $windowStart = Carbon::now('UTC')->addDays($days);
        $windowEnd = $windowStart->copy()->addHour();

        $sent = 0;

        Event::query()
            ->where('status', '!=', 'cancelled')
            ->where('created_time', '>=', $windowStart->timestamp)
            ->where('created_time', '<', $windowEnd->timestamp)
            ->whereHas('attendees', fn ($query) => $query->whereNull($column))
            ->with(['attendees' => fn ($query) => $query->whereNull($column)])
            ->chunkById(100, function ($events) use ($stage, $column, &$sent) {
                /** @var Collection<int, Event> $events */
                foreach ($events as $event) {
                    foreach ($event->attendees as $attendee) {
                        /** @var Attendee $attendee */
                        Mail::to($attendee->email)->queue(new EventReminder($event, $attendee, $stage));
                        $attendee->update([$column => now()]);
                        $sent++;
                    }
                }
            });

        $this->info("Sent {$sent} {$stage} reminder(s).");
    }
}
