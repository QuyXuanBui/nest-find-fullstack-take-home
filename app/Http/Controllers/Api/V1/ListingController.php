<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    protected GeminiService $geminiService;

    public function __construct(GeminiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    /**
     * GET /api/v1/listings
     * Fetch all listings with traditional query filters.
     */
    public function index(Request $request)
    {
        $query = Listing::query();

        // Filter by property type (e.g. Studio, Apartment, House, Villa)
        if ($request->has('type') && !empty($request->type) && strtolower($request->type) !== 'all types') {
            $type = strtolower($request->type);
            $typeMap = [
                'studio' => 'Studio',
                'phòng đơn' => 'Studio',
                'apartment' => 'Apartment',
                'căn hộ' => 'Apartment',
                'chung cư' => 'Apartment',
                'duplex' => 'Apartment',
                'penthouse' => 'Apartment',
                'house' => 'House',
                'nhà riêng' => 'House',
                'nhà nguyên căn' => 'House',
                'nhà phố' => 'House',
                'villa' => 'Villa',
                'biệt thự' => 'Villa',
            ];
            if (isset($typeMap[$type])) {
                $query->where('property_type', $typeMap[$type]);
            } else {
                $query->where('property_type', 'like', '%' . $request->type . '%');
            }
        }

        // Filter by city (e.g. Hanoi, Da Nang, HCM)
        if ($request->has('city') && !empty($request->city)) {
            $city = strtolower($request->city);
            if (str_contains($city, 'hà nội') || str_contains($city, 'hanoi') || str_contains($city, 'hn') || str_contains($city, 'ha noi')) {
                $query->where('location_city', 'Hanoi');
            } elseif (str_contains($city, 'đà nẵng') || str_contains($city, 'da nang') || str_contains($city, 'dn')) {
                $query->where('location_city', 'Da Nang');
            } elseif (str_contains($city, 'hồ chí minh') || str_contains($city, 'ho chi minh') || str_contains($city, 'hcm') || str_contains($city, 'sài gòn') || str_contains($city, 'saigon') || str_contains($city, 'sg')) {
                $query->where('location_city', 'HCM');
            } else {
                $query->where('location_city', 'like', '%' . $request->city . '%');
            }
        }

        // Filter by district (e.g. Tay Ho, Ba Dinh)
        if ($request->has('district') && !empty($request->district)) {
            $query->where('location_district', 'like', '%' . $request->district . '%');
        }

        // Filter by min price
        if ($request->has('price_min') && is_numeric($request->price_min)) {
            $query->where('price_per_night', '>=', (float) $request->price_min);
        }

        // Filter by max price
        if ($request->has('price_max') && is_numeric($request->price_max)) {
            $query->where('price_per_night', '<=', (float) $request->price_max);
        }

        // Filter by beds
        if ($request->has('beds') && is_numeric($request->beds)) {
            $query->where('beds', '>=', (int) $request->beds);
        }

        // Filter by baths
        if ($request->has('baths') && is_numeric($request->baths)) {
            $query->where('baths', '>=', (int) $request->baths);
        }

        $listings = $query->orderBy('rating', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $listings,
        ]);
    }

    /**
     * POST /api/v1/listings/ai-search
     * Smart search using LLM query parsing.
     */
    public function aiSearch(Request $request)
    {
        $request->validate([
            'query' => 'required|string|max:1000',
        ]);

        $searchQuery = $request->input('query');
        
        // Parse the query via Gemini (or fallback rule parser)
        $filters = $this->geminiService->parseQuery($searchQuery);

        $dbQuery = Listing::query();

        if (!empty($filters['property_type'])) {
            $dbQuery->where('property_type', $filters['property_type']);
        }

        if (!empty($filters['location_city'])) {
            $dbQuery->where('location_city', 'like', '%' . $filters['location_city'] . '%');
        }

        if (!empty($filters['location_district'])) {
            $dbQuery->where('location_district', 'like', '%' . $filters['location_district'] . '%');
        }

        if (!empty($filters['price_min']) && is_numeric($filters['price_min'])) {
            $dbQuery->where('price_per_night', '>=', (float) $filters['price_min']);
        }

        if (!empty($filters['price_max']) && is_numeric($filters['price_max'])) {
            $dbQuery->where('price_per_night', '<=', (float) $filters['price_max']);
        }

        if (!empty($filters['beds']) && is_numeric($filters['beds'])) {
            $dbQuery->where('beds', '>=', (int) $filters['beds']);
        }

        if (!empty($filters['baths']) && is_numeric($filters['baths'])) {
            $dbQuery->where('baths', '>=', (int) $filters['baths']);
        }

        if (!empty($filters['keywords']) && is_array($filters['keywords'])) {
            $expandedKeywords = $this->geminiService->expandKeywords($filters['keywords']);
            $dbQuery->where(function ($q) use ($expandedKeywords) {
                foreach ($expandedKeywords as $keyword) {
                    $q->orWhere('description', 'like', '%' . $keyword . '%')
                      ->orWhere('title', 'like', '%' . $keyword . '%')
                      ->orWhere('amenities', 'like', '%' . $keyword . '%');
                }
            });
        }

        $listings = $dbQuery->orderBy('rating', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'query' => $searchQuery,
            'parsed_filters' => $filters,
            'data' => $listings,
        ]);
    }
}
