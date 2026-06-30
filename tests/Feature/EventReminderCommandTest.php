<?php

use App\Mail\EventReminder;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('emails attendees a 3-day reminder and stamps it so it is not resent', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create([
        'status' => 'published',
        'created_time' => Carbon::now('UTC')->addDays(3)->addMinutes(10)->timestamp,
    ]);
    $attendee = Attendee::factory()->for($event)->create();

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertQueued(EventReminder::class, fn ($mail) => $mail->hasTo($attendee->email) && $mail->stage === '3-day');

    expect($attendee->refresh()->reminder_3d_sent_at)->not->toBeNull();
    expect($attendee->reminder_24h_sent_at)->toBeNull();

    Mail::fake();
    $this->artisan('events:send-reminders')->assertSuccessful();
    Mail::assertNothingQueued();
});

it('emails attendees a 24-hour reminder for events starting tomorrow', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create([
        'status' => 'published',
        'created_time' => Carbon::now('UTC')->addHours(24)->addMinutes(5)->timestamp,
    ]);
    $attendee = Attendee::factory()->for($event)->create();

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertQueued(EventReminder::class, fn ($mail) => $mail->hasTo($attendee->email) && $mail->stage === '24-hour');
    expect($attendee->refresh()->reminder_24h_sent_at)->not->toBeNull();
});

it('does not remind attendees of cancelled events', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create([
        'status' => 'cancelled',
        'created_time' => Carbon::now('UTC')->addDays(3)->addMinutes(10)->timestamp,
    ]);
    Attendee::factory()->for($event)->create();

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertNothingQueued();
});
