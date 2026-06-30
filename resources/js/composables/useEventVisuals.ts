import { reactive, ref } from 'vue';
import type { EventVisual, EventVisualFilters } from '@/types/event';

interface ListingResponse {
    data: EventVisual[];
    current_page: number;
    last_page: number;
    total: number;
}

export function useEventVisuals(
    initialFilters: EventVisualFilters,
    perPage = 12,
) {
    const filters = reactive({ ...initialFilters });
    const events = ref<EventVisual[]>([]);
    const page = ref(1);
    const lastPage = ref(1);
    const total = ref(0);
    const loading = ref(false);
    const hasLoadedOnce = ref(false);

    async function fetchPage(targetPage: number, append = false) {
        loading.value = true;

        const params = new URLSearchParams({
            page: String(targetPage),
            per_page: String(perPage),
            date_from: filters.date_from ?? '',
            date_to: filters.date_to ?? '',
            city: filters.city ?? '',
            status: filters.status ?? '',
        });

        try {
            const response = await fetch(
                `/events-visual/data?${params.toString()}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );
            const payload: ListingResponse = await response.json();

            events.value = append
                ? [...events.value, ...payload.data]
                : payload.data;
            page.value = payload.current_page;
            lastPage.value = payload.last_page;
            total.value = payload.total;
            hasLoadedOnce.value = true;
        } finally {
            loading.value = false;
        }
    }

    function applyFilters() {
        fetchPage(1);
    }

    function loadMore() {
        if (!loading.value && page.value < lastPage.value) {
            fetchPage(page.value + 1, true);
        }
    }

    const hasMore = () => page.value < lastPage.value;

    fetchPage(1);

    return {
        filters,
        events,
        total,
        loading,
        hasLoadedOnce,
        applyFilters,
        loadMore,
        hasMore,
    };
}
