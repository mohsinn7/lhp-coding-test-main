<?php

namespace App\Support;

/**
 * Events don't carry real uploaded images, and the dataset is seeded into the
 * millions, so we don't persist per-event image rows. Instead each event
 * deterministically picks a handful of paths from a small pool of local
 * placeholder images, keyed off its own id, so the same event always shows
 * the same images without any extra storage.
 */
class EventImages
{
    private const POOL_SIZE = 8;

    private const IMAGES_PER_EVENT = 3;

    /**
     * @return list<string>
     */
    public static function for(string $eventId): array
    {
        $offset = crc32($eventId) % self::POOL_SIZE;

        $images = [];
        for ($i = 0; $i < self::IMAGES_PER_EVENT; $i++) {
            $index = ($offset + $i) % self::POOL_SIZE + 1;
            $images[] = "/images/events/placeholder-{$index}.svg";
        }

        return $images;
    }
}
