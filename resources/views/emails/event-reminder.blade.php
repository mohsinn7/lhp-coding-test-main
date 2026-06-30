<x-mail::message>
# {{ $stage === '3-day' ? 'Coming up in 3 days' : "It's almost time" }}

Hi {{ $attendee->name }}, just a reminder that **{{ $event->title() }}** starts
{{ $stage === '3-day' ? 'in 3 days' : 'in 24 hours' }}.

- **When:** {{ $event->startsAt()?->toDayDateTimeString() }} UTC
- **Where:** {{ $event->venueName() }} — {{ $event->locationLabel() }}

See you there!

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
