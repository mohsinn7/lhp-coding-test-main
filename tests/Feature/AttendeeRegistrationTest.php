<?php

use App\Mail\AttendeeConfirmed;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('registers an attendee and emails a confirmation', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create(['status' => 'published']);

    $response = $this->postJson(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $response->assertCreated()
        ->assertJsonPath('attendees_count', 1)
        ->assertJsonPath('already_registered', false);

    expect(Attendee::where('event_id', $event->id)->where('email', 'ada@example.com')->exists())->toBeTrue();

    Mail::assertQueued(AttendeeConfirmed::class, fn ($mail) => $mail->hasTo('ada@example.com'));
});

it('does not duplicate or re-email an attendee who registers twice', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create(['status' => 'published']);

    $this->postJson(route('events.attendees.store', $event), ['name' => 'Ada Lovelace', 'email' => 'ada@example.com'])
        ->assertCreated();

    $response = $this->postJson(route('events.attendees.store', $event), ['name' => 'Ada L.', 'email' => 'ada@example.com']);

    $response->assertOk()->assertJsonPath('already_registered', true);

    expect(Attendee::where('event_id', $event->id)->count())->toBe(1);
    Mail::assertQueued(AttendeeConfirmed::class, 1);
});

it('validates the rsvp form', function () {
    $event = Event::factory()->for(User::factory())->create();

    $this->postJson(route('events.attendees.store', $event), ['name' => '', 'email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email']);
});
