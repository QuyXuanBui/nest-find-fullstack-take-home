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
4. Identify property type from equivalents in either language:
   - "Studio" / "phòng đơn" -> "Studio"
   - "Apartment" / "căn hộ" / "chung cư" -> "Apartment"
   - "House" / "nhà riêng" / "nhà nguyên căn" / "nhà phố" -> "House"
   - "Villa" / "biệt thự" -> "Villa"
5. For "keywords", extract specific search terms or amenities mentioned (e.g. "ban công", "yên tĩnh", "làm việc", "gần trung tâm", "bể bơi", "view hồ", "nấu ăn", "đỗ xe", "balcony", "quiet", "pool", "lake view", "workspace"). You may extract them in English or Vietnamese as they appear in the query.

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
     * Expands extracted keywords into bilingual synonyms (both English and Vietnamese).
     *
     * @param array $keywords
     * @return array
     */
    public function expandKeywords(array $keywords): array
    {
        if (empty($keywords)) {
            return [];
        }

        $expanded = [];
        $concepts = [
            'balcony' => [
                'vietnamese' => ['ban công', 'ban công thoáng', 'hướng phố'],
                'english' => ['balcony', 'balconies']
            ],
            'quiet' => [
                'vietnamese' => ['yên tĩnh', 'thanh bình', 'yên bình', 'an ninh'],
                'english' => ['quiet', 'peaceful', 'calm', 'serene', 'secure']
            ],
            'workspace' => [
                'vietnamese' => ['làm việc', 'văn phòng', 'làm việc từ xa'],
                'english' => ['workspace', 'work', 'desk', 'remote work']
            ],
            'center' => [
                'vietnamese' => ['trung tâm', 'phố cổ', 'gần trung tâm'],
                'english' => ['center', 'central', 'downtown', 'near center']
            ],
            'pool' => [
                'vietnamese' => ['bể bơi', 'hồ bơi'],
                'english' => ['pool', 'swimming pool']
            ],
            'garden' => [
                'vietnamese' => ['sân vườn', 'vườn', 'nhà vườn'],
                'english' => ['garden', 'yard', 'garden house']
            ],
            'lake view' => [
                'vietnamese' => ['view hồ', 'nhìn ra hồ', 'hướng hồ', 'hồ tây', 'hồ gươm'],
                'english' => ['lake view', 'lakeview', 'lake-view']
            ],
            'airy' => [
                'vietnamese' => ['thoáng mát', 'thoáng đãng', 'đón gió', 'mát mẻ'],
                'english' => ['airy', 'breezy', 'cool']
            ],
            'parking' => [
                'vietnamese' => ['đỗ xe', 'gửi xe', 'bãi xe', 'chỗ đậu xe'],
                'english' => ['parking', 'garage']
            ],
            'motorcycle' => [
                'vietnamese' => ['xe máy'],
                'english' => ['motorcycle', 'motorbike']
            ],
            'thao dien' => [
                'vietnamese' => ['thảo điền'],
                'english' => ['thao dien']
            ],
            'kitchen' => [
                'vietnamese' => ['nấu ăn', 'bếp', 'phòng bếp'],
                'english' => ['kitchen', 'cooking', 'cook']
            ],
            'cozy' => [
                'vietnamese' => ['ấm cúng', 'ấm áp', 'xinh xắn'],
                'english' => ['cozy', 'warm', 'charming']
            ],
            'gym' => [
                'vietnamese' => ['phòng gym', 'thể hình'],
                'english' => ['gym', 'fitness']
            ],
            'bbq' => [
                'vietnamese' => ['bbq', 'nướng dã ngoại', 'sân nướng'],
                'english' => ['bbq', 'barbecue']
            ],
            'ac' => [
                'vietnamese' => ['điều hòa', 'máy lạnh'],
                'english' => ['air conditioning', 'air-conditioning', 'ac']
            ],
            'wifi' => [
                'vietnamese' => ['wifi', 'mạng', 'internet'],
                'english' => ['wifi', 'internet']
            ]
        ];

        foreach ($keywords as $keyword) {
            $keywordLower = Str::lower(trim($keyword));
            if (empty($keywordLower)) {
                continue;
            }
            $matched = false;
            foreach ($concepts as $concept) {
                $allTerms = array_merge($concept['vietnamese'], $concept['english']);
                if (in_array($keywordLower, $allTerms)) {
                    $expanded = array_merge($expanded, $allTerms);
                    $matched = true;
                } else {
                    foreach ($allTerms as $term) {
                        if (Str::contains($keywordLower, $term) || Str::contains($term, $keywordLower)) {
                            $expanded = array_merge($expanded, $allTerms);
                            $matched = true;
                            break;
                        }
                    }
                }
            }
            if (!$matched) {
                $expanded[] = $keywordLower;
            }
        }

        return array_values(array_unique(array_map('trim', $expanded)));
    }

    /**
     * Fallback parser using basic PHP string analysis/regex.
     */
    public function fallbackParse(string $query): array
    {
        $filters = $this->getEmptyFilters();
        $queryLower = Str::lower($query);

        // 1. Detect City
        if (Str::contains($queryLower, ['hà nội', 'hanoi', 'hn', 'ha noi'])) {
            $filters['location_city'] = 'Hanoi';
        } elseif (Str::contains($queryLower, ['đà nẵng', 'da nang', 'dn'])) {
            $filters['location_city'] = 'Da Nang';
        } elseif (Str::contains($queryLower, ['hồ chí minh', 'ho chi minh', 'hcm', 'sài gòn', 'saigon', 'sg'])) {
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
            'district 2' => ['quận 2', 'q2', 'district 2', 'thảo điền', 'thao dien'],
            'hai ba trung' => ['hai bà trưng', 'hai ba trung', 'hbt'],
            'long bien' => ['long biên', 'long bien'],
            'hai chau' => ['hải châu', 'hai chau'],
            'cam le' => ['cẩm lệ', 'cam le'],
            'binh thanh' => ['bình thạnh', 'binh thanh'],
            'phu nhuan' => ['phú nhuận', 'phu nhuan'],
            'district 4' => ['quận 4', 'q4', 'district 4'],
            'district 7' => ['quận 7', 'q7', 'district 7'],
            'district 9' => ['quận 9', 'q9', 'district 9'],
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
        // Check for max price patterns: "dưới 50$", "dưới 50 đô", "max 100", "< 60", "under 50", "below 50"
        if (preg_match('/(?:dưới|dưới\s*khoảng|dưới\s*tầm|nhỏ hơn|ít hơn|max|maximum|under|below|less\s*than|<)\s*(\d+)\s*(?:\$|đô|usd)/u', $queryLower, $matches)) {
            $filters['price_max'] = (int) $matches[1];
        } elseif (preg_match('/(?:dưới|dưới\s*khoảng|dưới\s*tầm|nhỏ hơn|ít hơn|max|maximum|under|below|less\s*than|<)\s*(\d+)/u', $queryLower, $matches)) {
            $filters['price_max'] = (int) $matches[1];
        }

        // Check for min price patterns: "trên 50$", "above 50 đô", "min 30", "> 40", "over 50"
        if (preg_match('/(?:trên|lớn hơn|nhiều hơn|min|minimum|above|over|more\s*than|at\s*least|>)\s*(\d+)\s*(?:\$|đô|usd)/u', $queryLower, $matches)) {
            $filters['price_min'] = (int) $matches[1];
        } elseif (preg_match('/(?:trên|lớn hơn|nhiều hơn|min|minimum|above|over|more\s*than|at\s*least|>)\s*(\d+)/u', $queryLower, $matches)) {
            $filters['price_min'] = (int) $matches[1];
        }

        // Check for range patterns: "từ 50 đến 100", "từ 50-100", "50$-100$", "from 50 to 100", "between 50 and 100"
        if (preg_match('/(?:từ|khoảng|from)\s*(\d+)\s*(?:đến|s|to|[-~])\s*(\d+)/u', $queryLower, $matches)) {
            $filters['price_min'] = (int) $matches[1];
            $filters['price_max'] = (int) $matches[2];
        } elseif (preg_match('/(?:between)\s*(\d+)\s*(?:and)\s*(\d+)/u', $queryLower, $matches)) {
            $filters['price_min'] = (int) $matches[1];
            $filters['price_max'] = (int) $matches[2];
        }

        // 5. Detect Beds / Baths
        if (preg_match('/(\d+)\s*(?:giường|phòng ngủ|bed|bedroom)s?/u', $queryLower, $matches)) {
            $filters['beds'] = (int) $matches[1];
        }
        if (preg_match('/(\d+)\s*(?:tắm|phòng tắm|bath|bathroom)s?/u', $queryLower, $matches)) {
            $filters['baths'] = (int) $matches[1];
        }

        // 6. Keywords
        $concepts = [
            'balcony' => [
                'vietnamese' => ['ban công', 'ban công thoáng', 'hướng phố'],
                'english' => ['balcony', 'balconies']
            ],
            'quiet' => [
                'vietnamese' => ['yên tĩnh', 'thanh bình', 'yên bình', 'an ninh'],
                'english' => ['quiet', 'peaceful', 'calm', 'serene', 'secure']
            ],
            'workspace' => [
                'vietnamese' => ['làm việc', 'văn phòng', 'làm việc từ xa'],
                'english' => ['workspace', 'work', 'desk', 'remote work']
            ],
            'center' => [
                'vietnamese' => ['trung tâm', 'phố cổ', 'gần trung tâm'],
                'english' => ['center', 'central', 'downtown', 'near center']
            ],
            'pool' => [
                'vietnamese' => ['bể bơi', 'hồ bơi'],
                'english' => ['pool', 'swimming pool']
            ],
            'garden' => [
                'vietnamese' => ['sân vườn', 'vườn', 'nhà vườn'],
                'english' => ['garden', 'yard', 'garden house']
            ],
            'lake view' => [
                'vietnamese' => ['view hồ', 'nhìn ra hồ', 'hướng hồ', 'hồ tây', 'hồ gươm'],
                'english' => ['lake view', 'lakeview', 'lake-view']
            ],
            'airy' => [
                'vietnamese' => ['thoáng mát', 'thoáng đãng', 'đón gió', 'mát mẻ'],
                'english' => ['airy', 'breezy', 'cool']
            ],
            'parking' => [
                'vietnamese' => ['đỗ xe', 'gửi xe', 'bãi xe', 'chỗ đậu xe'],
                'english' => ['parking', 'garage']
            ],
            'motorcycle' => [
                'vietnamese' => ['xe máy'],
                'english' => ['motorcycle', 'motorbike']
            ],
            'thao dien' => [
                'vietnamese' => ['thảo điền'],
                'english' => ['thao dien']
            ],
            'kitchen' => [
                'vietnamese' => ['nấu ăn', 'bếp', 'phòng bếp'],
                'english' => ['kitchen', 'cooking', 'cook']
            ],
            'cozy' => [
                'vietnamese' => ['ấm cúng', 'ấm áp', 'xinh xắn'],
                'english' => ['cozy', 'warm', 'charming']
            ],
            'gym' => [
                'vietnamese' => ['phòng gym', 'thể hình'],
                'english' => ['gym', 'fitness']
            ],
            'bbq' => [
                'vietnamese' => ['bbq', 'nướng dã ngoại', 'sân nướng'],
                'english' => ['bbq', 'barbecue']
            ],
            'ac' => [
                'vietnamese' => ['điều hòa', 'máy lạnh'],
                'english' => ['air conditioning', 'air-conditioning', 'ac']
            ],
            'wifi' => [
                'vietnamese' => ['wifi', 'mạng', 'internet'],
                'english' => ['wifi', 'internet']
            ]
        ];

        $keywords = [];
        foreach ($concepts as $concept) {
            $allPatterns = array_merge($concept['vietnamese'], $concept['english']);
            foreach ($allPatterns as $pattern) {
                if (Str::contains($queryLower, $pattern)) {
                    $keywords[] = $pattern;
                    break;
                }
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
