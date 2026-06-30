<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EventImageStrip from '@/components/EventImageStrip.vue';
import EventRsvpDialog from '@/components/EventRsvpDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardTitle } from '@/components/ui/card';
import { useEventVisuals } from '@/composables/useEventVisuals';
import { formatEventDateTime } from '@/lib/utils';
import type { CityGroup, EventVisualFilters } from '@/types/event';

const props = defineProps<{
    filters: EventVisualFilters;
    statuses: string[];
    cities: CityGroup[];
}>();

const {
    filters,
    events,
    total,
    loading,
    hasLoadedOnce,
    applyFilters,
    loadMore,
    hasMore,
} = useEventVisuals(props.filters, 12);

function statusVariant(status: string) {
    switch (status) {
        case 'published':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'sold_out':
            return 'secondary';
        default:
            return 'outline';
    }
}

function onRegistered(eventId: string, attendeesCount: number) {
    const event = events.value.find((e) => e.id === eventId);

    if (event) {
        event.attendees_count = attendeesCount;
    }
}
</script>

<template>
    <Head title="Events — Visual 1" />

    <div class="flex flex-col gap-6 p-4 md:p-8">
        <div>
            <h1 class="text-2xl font-semibold">Browse events</h1>
            <p class="text-sm text-muted-foreground">
                {{ total.toLocaleString() }} event{{ total === 1 ? '' : 's' }}
                matching your filters
            </p>
        </div>

        <form
            class="flex flex-wrap items-end gap-3 rounded-lg border bg-card p-4"
            @submit.prevent
        >
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="date_from"
                    >From</label
                >
                <input
                    id="date_from"
                    v-model="filters.date_from"
                    type="date"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="date_to"
                    >To</label
                >
                <input
                    id="date_to"
                    v-model="filters.date_to"
                    type="date"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="city"
                    >Location</label
                >
                <select
                    id="city"
                    v-model="filters.city"
                    class="h-9 min-w-40 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                >
                    <option value="">All locations</option>
                    <optgroup
                        v-for="group in cities"
                        :key="group.region"
                        :label="group.region"
                    >
                        <option
                            v-for="city in group.options"
                            :key="city.key"
                            :value="city.key"
                        >
                            {{ city.label }}
                        </option>
                    </optgroup>
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="status"
                    >Status</label
                >
                <select
                    id="status"
                    v-model="filters.status"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                >
                    <option value="all">All statuses</option>
                    <option v-for="s in statuses" :key="s" :value="s">
                        {{ s }}
                    </option>
                </select>
            </div>
        </form>

        <TransitionGroup
            tag="div"
            class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 translate-y-3"
            enter-to-class="opacity-100 translate-y-0"
        >
            <Card
                v-for="event in events"
                :key="event.id"
                class="overflow-hidden transition duration-200 hover:-translate-y-1 hover:shadow-lg"
            >
                <EventImageStrip
                    :images="event.images"
                    :alt="event.title"
                    class="aspect-video"
                />
                <CardContent class="flex flex-1 flex-col gap-3 pt-4">
                    <div class="flex items-start justify-between gap-2">
                        <CardTitle class="text-base leading-snug">{{
                            event.title
                        }}</CardTitle>
                        <Badge :variant="statusVariant(event.status)">{{
                            event.status
                        }}</Badge>
                    </div>
                    <p class="line-clamp-2 text-sm text-muted-foreground">
                        {{ event.description }}
                    </p>
                    <div
                        class="flex flex-col gap-1 text-sm text-muted-foreground"
                    >
                        <span>📍 {{ event.location_label }}</span>
                        <span
                            >🗓️ {{ formatEventDateTime(event.starts_at) }}</span
                        >
                    </div>
                    <div class="mt-auto flex items-center justify-between pt-2">
                        <span class="text-xs text-muted-foreground"
                            >{{ event.attendees_count }} interested</span
                        >
                        <EventRsvpDialog
                            :event-id="event.id"
                            :event-title="event.title"
                            :disabled="event.status !== 'published'"
                            @registered="
                                (count) => onRegistered(event.id, count)
                            "
                        />
                    </div>
                </CardContent>
            </Card>
        </TransitionGroup>

        <p
            v-if="!loading && hasLoadedOnce && events.length === 0"
            class="py-12 text-center text-muted-foreground"
        >
            No events match these filters.
        </p>

        <div v-if="hasMore() || loading" class="flex justify-center pt-2">
            <Button variant="outline" :disabled="loading" @click="loadMore">
                {{ loading ? 'Loading…' : 'Load more' }}
            </Button>
        </div>
    </div>
</template>
