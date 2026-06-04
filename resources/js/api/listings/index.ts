import api from "@/api";
import type { Listing, AiFeedback } from "@/types/listings";

interface ListingsResponse {
    data: Listing[];
    parsed_filters?: AiFeedback | null;
}

export const fetchListings = async (
    params: Record<string, string | number> = {},
) => {
    const response = await api.get<ListingsResponse>("/listings", {
        params,
    });
    return response.data;
};

export const fetchAiSearch = async (query: string) => {
    const response = await api.post<ListingsResponse>("/listings/ai-search", {
        query,
    });
    return response.data;
};
