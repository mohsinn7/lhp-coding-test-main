<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('renders both visual pages with filters and cities', function () {
    $this->get(route('events.visual1'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/VisualOne')->has('cities'));

    $this->get(route('events.visual2'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/VisualTwo')->has('cities'));
});

it('filters the visual listing by date range', function () {
    $user = User::factory()->create();

    $inRange = Event::factory()->for($user)->create([
        'status' => 'published',
        'created_time' => Carbon::parse('2030-06-15', 'UTC')->timestamp,
    ]);
    Event::factory()->for($user)->create([
        'status' => 'published',
        'created_time' => Carbon::parse('2030-01-01', 'UTC')->timestamp,
    ]);

    $this->getJson(route('events.visual.data', ['date_from' => '2030-06-01', 'date_to' => '2030-06-30']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $inRange->id);
});

it('filters the visual listing by location', function () {
    $user = User::factory()->create();

    $nearNewYork = Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 40.7128,
        'longitude' => -74.0060,
    ]);
    Event::factory()->for($user)->create([
        'status' => 'published',
        'latitude' => 51.50,
        'longitude' => -0.12,
    ]);

    $this->getJson(route('events.visual.data', ['city' => 'new-york', 'date_from' => '']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $nearNewYork->id)
        ->assertJsonPath('data.0.location_label', 'New York, United States');
});

it('only returns published events by default', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'draft']);
    Event::factory()->for($user)->create(['status' => 'published']);

    $this->getJson(route('events.visual.data', ['date_from' => '']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'published');
});
