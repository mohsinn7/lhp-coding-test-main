<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    reactive,
    watch,
} from 'vue';
import EventImageStrip from '@/components/EventImageStrip.vue';
import EventRsvpDialog from '@/components/EventRsvpDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useEventVisuals } from '@/composables/useEventVisuals';
import { formatEventDay, formatEventTime } from '@/lib/utils';
import type { CityGroup, EventVisual, EventVisualFilters } from '@/types/event';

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
} = useEventVisuals(props.filters, 20);

const statusPills = computed(() => ['all', ...props.statuses]);

function selectStatus(status: string) {
    filters.status = status;
    applyFilters();
}

const days = computed(() => {
    const groups: { day: string; events: EventVisual[] }[] = [];
    const indexByDay = new Map<string, number>();

    for (const event of events.value) {
        const day = formatEventDay(event.starts_at);

        if (!indexByDay.has(day)) {
            indexByDay.set(day, groups.length);
            groups.push({ day, events: [] });
        }

        groups[indexByDay.get(day)!].events.push(event);
    }

    return groups;
});

function onRegistered(eventId: string, attendeesCount: number) {
    const event = events.value.find((e) => e.id === eventId);

    if (event) {
        event.attendees_count = attendeesCount;
    }
}

const revealed = reactive(new Set<string>());
let observer: IntersectionObserver | null = null;

function observeRows() {
    nextTick(() => {
        document
            .querySelectorAll('[data-reveal]')
            .forEach((el) => observer?.observe(el));
    });
}

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    const id = (entry.target as HTMLElement).dataset.reveal;

                    if (id) {
                        revealed.add(id);
                    }

                    observer?.unobserve(entry.target);
                }
            }
        },
        { rootMargin: '0px 0px -10% 0px', threshold: 0.1 },
    );
    observeRows();
});

watch(events, () => observeRows());

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head title="Events — Visual 2" />

    <div class="flex flex-col gap-6 p-4 md:p-8">
        <div>
            <h1 class="text-2xl font-semibold">Upcoming events timeline</h1>
            <p class="text-sm text-muted-foreground">
                {{ total.toLocaleString() }} event{{ total === 1 ? '' : 's' }}
                matching your filters
            </p>
        </div>

        <div
            class="flex flex-wrap items-end gap-3 rounded-lg border bg-card p-4"
        >
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="t2-date_from"
                    >From</label
                >
                <input
                    id="t2-date_from"
                    v-model="filters.date_from"
                    type="date"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="t2-date_to"
                    >To</label
                >
                <input
                    id="t2-date_to"
                    v-model="filters.date_to"
                    type="date"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs text-muted-foreground" for="t2-city"
                    >Location</label
                >
                <select
                    id="t2-city"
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
            <div class="flex flex-wrap gap-2 pb-0.5">
                <button
                    v-for="status in statusPills"
                    :key="status"
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs capitalize transition"
                    :class="
                        filters.status === status
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-input bg-background text-muted-foreground hover:bg-muted'
                    "
                    @click="selectStatus(status)"
                >
                    {{ status === 'all' ? 'All' : status }}
                </button>
            </div>
        </div>

        <div class="relative flex flex-col gap-10 border-l pl-6">
            <div v-for="group in days" :key="group.day">
                <div
                    class="sticky top-0 z-10 mb-4 -ml-6 bg-background/95 py-1 pl-6 text-sm font-semibold text-muted-foreground backdrop-blur"
                >
                    {{ group.day }}
                </div>

                <div class="flex flex-col gap-4">
                    <div
                        v-for="event in group.events"
                        :key="event.id"
                        :data-reveal="event.id"
                        class="relative flex flex-col gap-4 rounded-lg border bg-card p-4 transition duration-500 ease-out sm:flex-row sm:items-center"
                        :class="
                            revealed.has(event.id)
                                ? 'translate-y-0 opacity-100'
                                : 'translate-y-6 opacity-0'
                        "
                    >
                        <span
                            class="absolute top-6 -left-[1.95rem] h-2.5 w-2.5 rounded-full bg-primary sm:block"
                        />

                        <EventImageStrip
                            :images="event.images"
                            :alt="event.title"
                            :show-dots="false"
                            :auto-rotate-ms="2000"
                            class="h-24 w-full rounded-md sm:h-20 sm:w-32"
                        />

                        <div class="flex-1 space-y-1">
                            <div class="flex items-center gap-2">
                                <span
                                    class="font-mono text-xs text-muted-foreground"
                                    >{{
                                        formatEventTime(event.starts_at)
                                    }}</span
                                >
                                <Badge variant="outline">{{
                                    event.type
                                }}</Badge>
                            </div>
                            <h2 class="font-semibold">{{ event.title }}</h2>
                            <p
                                class="line-clamp-1 text-sm text-muted-foreground"
                            >
                                {{ event.description }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                📍 {{ event.location_label }} ·
                                {{ event.venue_name }}
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-3 sm:flex-col sm:items-end sm:gap-2"
                        >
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
                    </div>
                </div>
            </div>

            <p
                v-if="!loading && hasLoadedOnce && events.length === 0"
                class="py-12 text-center text-muted-foreground"
            >
                No events match these filters.
            </p>
        </div>

        <div v-if="hasMore() || loading" class="flex justify-center pt-2">
            <Button variant="outline" :disabled="loading" @click="loadMore">
                {{ loading ? 'Loading…' : 'Load more' }}
            </Button>
        </div>
    </div>
</template>
