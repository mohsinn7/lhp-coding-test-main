# Decisions

Notes on the choices made implementing the Event Visuals coding test, and why.

## The dataset is the constraint

`EventSeeder` seeds ~1.25M events by default. That ruled out anything that does per-row
work at seed time or unindexed scans at request time, and shaped most of the decisions below.

## Location: offline nearest-city lookup, not a geocoding API

Events only have `latitude`/`longitude`. Rather than call an external geocoding service
(slow, rate-limited, and infeasible to do for every row of a million-row table), `CityDirectory`
(`app/Support/CityDirectory.php`) ships a static list of named anchors that mirror the exact
coordinates `EventSeeder::CITY_ANCHORS` jitters around. A human-readable label is resolved via
nearest-anchor (haversine distance), and the same anchor list powers the location *filter* as a
lat/lng bounding box — so filtering stays a fast indexed range query instead of computing
haversine distance over the whole table.

## Images: deterministic placeholders, not a database table

Events don't have images. Persisting an `event_images` row (or two) for 1.25M events would mean
millions of extra rows for a feature that explicitly allows reusing placeholder files. Instead,
`EventImages::for($eventId)` deterministically picks 2-3 paths out of 8 local placeholder SVGs
(`public/images/events/`) based on a hash of the event's own id — same event always shows the
same images, no extra storage, images are served locally as required.

## No map widget

No map/tile library is installed, and pulling one in would mean either a paid tile provider key
or hot-linking tiles — counter to "served locally." The prompt explicitly allows a calendar or
timeline as an alternative to a map, so Visual 1 is a card grid and Visual 2 is a day-grouped
timeline; both show the resolved text location instead.

## Date/time: store and filter in UTC, render in the viewer's timezone

`created_time` (the event's start, confirmed identical to `payload.schedule.starts_at` in both
the seeder and `EventFactory`) is a Unix timestamp and is treated as UTC throughout the backend,
matching `config/app.php`'s `timezone`. The frontend renders it with
`Intl.DateTimeFormat(undefined, ...)`, which uses the browser's local timezone automatically —
no timezone picker needed, and it's correct for any viewer regardless of where the event is.

## Reminders are idempotent, not one-shot

`events:send-reminders` (scheduled hourly in `routes/console.php`) computes a 1-hour window
around "starts in 3 days" / "starts in 24 hours" against the indexed `created_time` column, and
stamps `reminder_3d_sent_at` / `reminder_24h_sent_at` on the attendee as it sends. Re-running the
command (e.g. if the scheduler fires twice, or a deploy restarts it) never double-sends.
Cancelled events are skipped.

## Existing perf-harness left untouched

`EventController`, `Events/Index.vue`, and the `events`/`events/data` routes are a pre-existing
performance-testing harness (covered by `tests/Feature/EventListingTest.php`). The new feature
lives in its own `EventVisualController` / `AttendeeController` and `events-visual/*` routes so
none of that harness's behavior changed.

## One unrelated bug fixed in passing

`bootstrap/app.php` had `shouldRenderJsonWhen` hard-restricted to `api/*` paths, so any
non-`/api` endpoint returning validation errors (including the new RSVP endpoint) would 302
redirect-back instead of returning JSON, even when the request explicitly sent
`Accept: application/json`. Widened it to `$request->is('api/*') || $request->expectsJson()` —
restores Laravel's normal JSON-detection as a fallback without changing existing `/api/*` behavior.
