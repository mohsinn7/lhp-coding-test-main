<?php

namespace App\Models;

use App\Support\CityDirectory;
use App\Support\EventImages;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property-read int|null $attendees_count
 */
class Event extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Attendee, $this>
     */
    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class);
    }

    public function title(): string
    {
        return (string) ($this->payload['name'] ?? 'Untitled event');
    }

    public function description(): string
    {
        return (string) ($this->payload['description'] ?? '');
    }

    public function venueName(): string
    {
        return (string) ($this->payload['venue']['name'] ?? '');
    }

    public function locationLabel(): string
    {
        return CityDirectory::nearest($this->latitude, $this->longitude)['label'];
    }

    /**
     * @return list<string>
     */
    public function images(): array
    {
        return EventImages::for($this->id);
    }

    public function startsAt(): ?Carbon
    {
        return $this->created_time !== null
            ? Carbon::createFromTimestampUTC($this->created_time)
            : null;
    }

    public function endsAt(): ?Carbon
    {
        $endsAt = $this->payload['schedule']['ends_at'] ?? null;

        return $endsAt !== null ? Carbon::createFromTimestampUTC((int) $endsAt) : null;
    }
}
