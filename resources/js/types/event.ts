export interface EventVisual {
    id: string;
    title: string;
    description: string;
    type: string;
    status: string;
    location_label: string;
    venue_name: string;
    starts_at: string | null;
    ends_at: string | null;
    images: string[];
    attendees_count: number;
}

export interface CityOption {
    key: string;
    label: string;
}

export interface CityGroup {
    region: string;
    options: CityOption[];
}

export interface EventVisualFilters {
    date_from: string;
    date_to: string | null;
    city: string | null;
    status: string | null;
}
