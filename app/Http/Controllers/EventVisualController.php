<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\CityDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventVisualController extends Controller
{
    private const STATUSES = ['draft', 'published', 'cancelled', 'sold_out'];

    private const DEFAULT_PER_PAGE = 12;

    private const MAX_PER_PAGE = 60;

    public function visual1(Request $request): Response
    {
        return Inertia::render('Events/VisualOne', $this->sharedProps($request));
    }

    public function visual2(Request $request): Response
    {
        return Inertia::render('Events/VisualTwo', $this->sharedProps($request));
    }

    public function data(Request $request): JsonResponse
    {
        $perPage = (int) min(
            self::MAX_PER_PAGE,
            max(1, (int) $request->input('per_page', self::DEFAULT_PER_PAGE)),
        );

        $events = $this->filteredQuery($request)
            ->withCount('attendees')
            ->orderBy('created_time')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'data' => $events->getCollection()->map($this->present(...))->all(),
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sharedProps(Request $request): array
    {
        return [
            'filters' => $this->normalizedFilters($request),
            'statuses' => self::STATUSES,
            'cities' => $this->groupedCities(),
        ];
    }

    /**
     * @return array{date_from: string, date_to: string|null, city: string|null, status: string|null}
     */
    private function normalizedFilters(Request $request): array
    {
        return [
            'date_from' => $request->input('date_from', Carbon::now('UTC')->toDateString()),
            'date_to' => $request->input('date_to'),
            'city' => $request->input('city', ''),
            'status' => $request->input('status', 'published'),
        ];
    }

    /**
     * @return Builder<Event>
     */
    private function filteredQuery(Request $request): Builder
    {
        $filters = $this->normalizedFilters($request);

        $query = Event::query();

        if ($filters['date_from']) {
            $query->where('created_time', '>=', Carbon::parse($filters['date_from'], 'UTC')->startOfDay()->timestamp);
        }

        if ($filters['date_to']) {
            $query->where('created_time', '<=', Carbon::parse($filters['date_to'], 'UTC')->endOfDay()->timestamp);
        }

        if ($filters['status'] && in_array($filters['status'], self::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if ($filters['city']) {
            $box = CityDirectory::boundingBox($filters['city']);

            if ($box !== null) {
                $query->whereBetween('latitude', [$box['minLat'], $box['maxLat']])
                    ->whereBetween('longitude', [$box['minLng'], $box['maxLng']]);
            }
        }

        return $query;
    }

    /**
     * @return array<int, array{region: string, options: list<array{key: string, label: string}>}>
     */
    private function groupedCities(): array
    {
        $groups = [];

        foreach (CityDirectory::all() as $anchor) {
            $groups[$anchor['region']][] = ['key' => $anchor['key'], 'label' => $anchor['label']];
        }

        return collect($groups)
            ->map(fn (array $options, string $region) => ['region' => $region, 'options' => $options])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Event $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title(),
            'description' => Str::limit($event->description(), 160),
            'type' => $event->type,
            'status' => $event->status,
            'location_label' => $event->locationLabel(),
            'venue_name' => $event->venueName(),
            'starts_at' => $event->startsAt()?->toIso8601String(),
            'ends_at' => $event->endsAt()?->toIso8601String(),
            'images' => $event->images(),
            'attendees_count' => $event->attendees_count,
        ];
    }
}
