<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeminiService
{
    protected ?string $apiKey;
    protected string $model;

    public function __construct()
    {
        // Try getting API key from services config or env
        $this->apiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        $this->model = config('services.gemini.model', 'gemini-1.5-flash');
    }

    /**
     * Parses a natural language query into structured database filters.
     *
     * @param string $query
     * @return array
     */
    public function parseQuery(string $query): array
    {
        if (empty($query)) {
            return $this->getEmptyFilters();
        }

        // If no API key is set, fall back to local rule-based parser immediately
        if (empty($this->apiKey)) {
            Log::info('Gemini API key is not configured. Using fallback rule-based parser.');
            return $this->fallbackParse($query);
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $this->buildPrompt($query)
                            ]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json'
                ]
            ]);

            if ($response->successful()) {
                $result = $response->json();
                $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
                
                // Clean response text if LLM returned markdown code blocks (e.g. ```json ... ```)
                $cleanJson = preg_replace('/^```json\s*|```$/m', '', $text);
                $cleanJson = trim($cleanJson);

                $filters = json_decode($cleanJson, true);

                if (is_array($filters)) {
                    Log::info('Successfully parsed search query with Gemini API', [
                        'query' => $query,
                        'parsed' => $filters
                    ]);
                    return $this->normalizeFilters($filters);
                }
            }

            Log::warning('Gemini API request failed or returned invalid JSON. Using fallback parser.', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        } catch (\Exception $e) {
            Log::error('Exception occurred during Gemini API search request: ' . $e->getMessage());
        }

        // Return fallback if API call failed
        return $this->fallbackParse($query);
    }

    /**
     * Standard prompt for Gemini API.
     */
    protected function buildPrompt(string $query): string
    {
        return <<<PROMPT
You are a backend query parser for a Vietnamese real estate search application called NestFind.
Convert the following natural language query into a structured JSON filter object.
Query: "{$query}"

Schema of output JSON:
{
  "property_type": "Studio" | "Apartment" | "House" | "Villa" | null,
  "location_city": "Hanoi" | "Da Nang" | "HCM" | null,
  "location_district": "Tay Ho" | "Ba Dinh" | "Hoan Kiem" | "Dong Da" | "Cau Giay" | null,
  "price_min": number | null,
  "price_max": number | null,
  "beds": number | null,
  "baths": number | null,
  "keywords": array of strings | null
}

Instructions:
1. Translate Vietnamese names like 'Hà Nội' to 'Hanoi', 'Đà Nẵng' to 'Da Nang', 'Sài Gòn' / 'Hồ Chí Minh' to 'HCM'.
2. Extract districts without accents. Map them to standard districts like: 'Tay Ho', 'Ba Dinh', 'Hoan Kiem', 'Dong Da', 'Cau Giay', 'Son Tra', 'Ngu Hanh Son', 'District 1', 'District 3', etc.
3. Keep prices in USD. (If user searches in VND like "1 triệu", convert to USD: 1,000,000 VND is approximately 40 USD).
4. Identify property type from Vietnamese equivalents:
   - "Studio" / "phòng đơn" -> "Studio"
   - "Apartment" / "căn hộ" / "chung cư" -> "Apartment"
   - "House" / "nhà riêng" / "nhà nguyên căn" / "nhà phố" -> "House"
   - "Villa" / "biệt thự" -> "Villa"
5. For "keywords", extract specific search terms or amenities mentioned (e.g. "ban công", "yên tĩnh", "làm việc", "gần trung tâm", "bể bơi", "view hồ", "nấu ăn", "đỗ xe"). Keep them in lowercase Vietnamese or English as described in the query.

Return ONLY the raw JSON object. Do not include markdown code block syntax.
PROMPT;
    }

    /**
     * Normalize the parsed filters from LLM to ensure all expected keys exist.
     */
    protected function normalizeFilters(array $filters): array
    {
        $default = $this->getEmptyFilters();
        
        return array_merge($default, array_intersect_key($filters, $default));
    }

    /**
     * Fallback parser using basic PHP string analysis/regex.
     */
    public function fallbackParse(string $query): array
    {
        $filters = $this->getEmptyFilters();
        $queryLower = Str::lower($query);

        // 1. Detect City
        if (Str::contains($queryLower, ['hà nội', 'hanoi', 'hn'])) {
            $filters['location_city'] = 'Hanoi';
        } elseif (Str::contains($queryLower, ['đà nẵng', 'da nang', 'dn'])) {
            $filters['location_city'] = 'Da Nang';
        } elseif (Str::contains($queryLower, ['hồ chí minh', 'hcm', 'sài gòn', 'saigon', 'sg'])) {
            $filters['location_city'] = 'HCM';
        }

        // 2. Detect District
        $districts = [
            'tay ho' => ['tây hồ', 'tay ho'],
            'ba dinh' => ['ba đình', 'ba dinh'],
            'hoan kiem' => ['hoàn kiếm', 'hoan kiem'],
            'dong da' => ['đống đa', 'dong da'],
            'cau giay' => ['cầu giấy', 'cau giay'],
            'son tra' => ['sơn trà', 'son tra'],
            'ngu hanh son' => ['ngũ hành sơn', 'ngu hanh son'],
            'district 1' => ['quận 1', 'q1', 'district 1'],
            'district 3' => ['quận 3', 'q3', 'district 3'],
            'district 2' => ['quận 2', 'q2', 'district 2', 'thảo điền'],
        ];

        foreach ($districts as $key => $patterns) {
            if (Str::contains($queryLower, $patterns)) {
                $filters['location_district'] = Str::title($key);
                break;
            }
        }

        // 3. Detect Property Type
        if (Str::contains($queryLower, ['studio', 'phòng đơn'])) {
            $filters['property_type'] = 'Studio';
        } elseif (Str::contains($queryLower, ['căn hộ', 'apartment', 'chung cư', 'duplex', 'penthouse'])) {
            $filters['property_type'] = 'Apartment';
        } elseif (Str::contains($queryLower, ['nhà riêng', 'nhà nguyên căn', 'nhà phố', 'house'])) {
            $filters['property_type'] = 'House';
        } elseif (Str::contains($queryLower, ['biệt thự', 'villa'])) {
            $filters['property_type'] = 'Villa';
        }

        // 4. Detect Price Filters (Simple regex parsing for numbers)
        // Check for max price patterns: "dưới 50$", "dưới 50 đô", "max 100", "< 60"
        if (preg_match('/(?:dưới|dưới\s*khoảng|dưới\s*tầm|nhỏ hơn|ít hơn|max|<)\s*(\d+)\s*(?:\$|đô|usd)/u', $queryLower, $matches)) {
            $filters['price_max'] = (int) $matches[1];
        } elseif (preg_match('/(?:dưới|dưới\s*khoảng|dưới\s*tầm|nhỏ hơn|ít hơn|max|<)\s*(\d+)/u', $queryLower, $matches)) {
            $filters['price_max'] = (int) $matches[1];
        }

        // Check for min price patterns: "trên 50$", "trên 50 đô", "min 30", "> 40"
        if (preg_match('/(?:trên|lớn hơn|nhiều hơn|min|>)\s*(\d+)\s*(?:\$|đô|usd)/u', $queryLower, $matches)) {
            $filters['price_min'] = (int) $matches[1];
        }

        // Check for range patterns: "từ 50 đến 100", "từ 50-100", "50$-100$"
        if (preg_match('/(?:từ|khoảng)\s*(\d+)\s*(?:đến|s|[-~])\s*(\d+)/u', $queryLower, $matches)) {
            $filters['price_min'] = (int) $matches[1];
            $filters['price_max'] = (int) $matches[2];
        }

        // 5. Detect Beds / Baths
        if (preg_match('/(\d+)\s*(?:giường|phòng ngủ|bed)/u', $queryLower, $matches)) {
            $filters['beds'] = (int) $matches[1];
        }
        if (preg_match('/(\d+)\s*(?:tắm|phòng tắm|bath)/u', $queryLower, $matches)) {
            $filters['baths'] = (int) $matches[1];
        }

        // 6. Keywords
        $keywordsList = [
            'ban công', 'yên tĩnh', 'làm việc', 'trung tâm', 'bể bơi', 'hồ bơi', 'sân vườn', 'view hồ', 'thoáng mát', 'đỗ xe', 'xe máy', 'thảo điền'
        ];
        $keywords = [];
        foreach ($keywordsList as $keyword) {
            if (Str::contains($queryLower, $keyword)) {
                $keywords[] = $keyword;
            }
        }
        if (!empty($keywords)) {
            $filters['keywords'] = $keywords;
        }

        return $filters;
    }

    protected function getEmptyFilters(): array
    {
        return [
            'property_type' => null,
            'location_city' => null,
            'location_district' => null,
            'price_min' => null,
            'price_max' => null,
            'beds' => null,
            'baths' => null,
            'keywords' => null,
        ];
    }
}
