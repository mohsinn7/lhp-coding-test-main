<?php

namespace App\Http\Controllers;

use App\Mail\AttendeeConfirmed;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AttendeeController extends Controller
{
    public function store(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $attendee = Attendee::firstOrCreate(
            ['event_id' => $event->id, 'email' => $validated['email']],
            ['name' => $validated['name']],
        );

        if ($attendee->wasRecentlyCreated) {
            Mail::to($attendee->email)->queue(new AttendeeConfirmed($event, $attendee));
        }

        return response()->json([
            'attendee' => ['name' => $attendee->name, 'email' => $attendee->email],
            'already_registered' => ! $attendee->wasRecentlyCreated,
            'attendees_count' => $event->attendees()->count(),
        ], $attendee->wasRecentlyCreated ? 201 : 200);
    }
}
