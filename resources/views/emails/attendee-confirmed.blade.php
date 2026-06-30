<x-mail::message>
# You're on the list, {{ $attendee->name }}!

You've successfully registered for **{{ $event->title() }}**.

- **When:** {{ $event->startsAt()?->toDayDateTimeString() }} UTC
- **Where:** {{ $event->venueName() }} — {{ $event->locationLabel() }}

We'll send you a reminder as the event approaches.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
