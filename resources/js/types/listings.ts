export interface Listing {
    id: number;
    title: string;
    property_type: "Studio" | "Apartment" | "House" | "Villa";
    location_city: string;
    location_district: string;
    price_per_night: string;
    beds: number;
    baths: number;
    rating: number;
    review_count: number;
    thumbnail_url: string | null;
    amenities: string[];
    description: string | null;
}

export interface AiFeedback {
    property_type: string | null;
    location_city: string | null;
    location_district: string | null;
    price_min: number | null;
    price_max: number | null;
    beds: number | null;
    baths: number | null;
    keywords: string[] | null;
}
