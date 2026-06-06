<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed some specific listings for testing
        Listing::create([
            'title' => 'Studio Ba Dinh',
            'slug' => 'studio-ba-dinh',
            'property_type' => 'Studio',
            'location_city' => 'Hanoi',
            'location_district' => 'Ba Dinh',
            'price_per_night' => 40.00,
            'beds' => 1,
            'baths' => 1,
            'rating' => 4.9,
            'review_count' => 10,
            'thumbnail_url' => 'https://example.com/thumb1.jpg',
            'amenities' => ['balcony', 'workspace'],
            'description' => 'Một căn studio yên tĩnh để làm việc tại Ba Đình.',
        ]);

        Listing::create([
            'title' => 'Apartment Tay Ho',
            'slug' => 'apartment-tay-ho',
            'property_type' => 'Apartment',
            'location_city' => 'Hanoi',
            'location_district' => 'Tay Ho',
            'price_per_night' => 80.00,
            'beds' => 2,
            'baths' => 2,
            'rating' => 4.8,
            'review_count' => 5,
            'thumbnail_url' => 'https://example.com/thumb2.jpg',
            'amenities' => ['balcony', 'pool'],
            'description' => 'Căn hộ chung cư view hồ tây thoáng mát.',
        ]);

        Listing::create([
            'title' => 'Villa Da Nang',
            'slug' => 'villa-da-nang',
            'property_type' => 'Villa',
            'location_city' => 'Da Nang',
            'location_district' => 'Son Tra',
            'price_per_night' => 200.00,
            'beds' => 4,
            'baths' => 3,
            'rating' => 5.0,
            'review_count' => 2,
            'thumbnail_url' => 'https://example.com/thumb3.jpg',
            'amenities' => ['pool', 'bbq'],
            'description' => 'Biệt thự biển có bể bơi ngoài trời quận Sơn Trà.',
        ]);
    }

    /**
     * Test getting all listings.
     */
    public function test_can_get_all_listings(): void
    {
        $response = $this->getJson('/api/v1/listings');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'slug',
                        'property_type',
                        'location_city',
                        'location_district',
                        'price_per_night',
                        'beds',
                        'baths',
                        'rating',
                        'review_count',
                        'thumbnail_url',
                        'amenities',
                        'description',
                    ]
                ]
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    /**
     * Test filtering listings by type.
     */
    public function test_can_filter_listings_by_type(): void
    {
        $response = $this->getJson('/api/v1/listings?type=Studio');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Studio Ba Dinh', $response->json('data.0.title'));
    }

    /**
     * Test filtering listings by city.
     */
    public function test_can_filter_listings_by_city(): void
    {
        $response = $this->getJson('/api/v1/listings?city=Da Nang');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Villa Da Nang', $response->json('data.0.title'));
    }

    /**
     * Test filtering listings by price range.
     */
    public function test_can_filter_listings_by_price_range(): void
    {
        $response = $this->getJson('/api/v1/listings?price_min=50&price_max=150');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Apartment Tay Ho', $response->json('data.0.title'));
    }

    /**
     * Test AI smart search fallback parser.
     */
    public function test_ai_search_uses_fallback_parser_correctly(): void
    {
        // Force service to use fallback parser by not having a key
        config(['services.gemini.key' => null]);

        $response = $this->postJson('/api/v1/listings/ai-search', [
            'query' => 'Tìm căn studio yên tĩnh ở Hà Nội',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'query',
                'parsed_filters',
                'data',
            ]);

        // Fallback parser should detect Studio, Hanoi, and "yên tĩnh" keyword
        $this->assertEquals('Studio', $response->json('parsed_filters.property_type'));
        $this->assertEquals('Hanoi', $response->json('parsed_filters.location_city'));
        $this->assertContains('yên tĩnh', $response->json('parsed_filters.keywords'));

        // Should return only 1 result matching Studio Ba Dinh (since studio is specified)
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Studio Ba Dinh', $response->json('data.0.title'));
    }

    /**
     * Test AI smart search with keywords.
     */
    public function test_ai_search_filters_by_keywords(): void
    {
        config(['services.gemini.key' => null]);

        // Query for "bể bơi" which matches the Villa in Da Nang description
        $response = $this->postJson('/api/v1/listings/ai-search', [
            'query' => 'Biệt thự có bể bơi ở Đà Nẵng',
        ]);

        $response->assertStatus(200);
        
        $this->assertEquals('Villa', $response->json('parsed_filters.property_type'));
        $this->assertEquals('Da Nang', $response->json('parsed_filters.location_city'));
        
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Villa Da Nang', $response->json('data.0.title'));
    }

    /**
     * Test AI smart search fallback parser with English query terms.
     */
    public function test_ai_search_english_fallback_quiet_studio(): void
    {
        config(['services.gemini.key' => null]);

        $response = $this->postJson('/api/v1/listings/ai-search', [
            'query' => 'a quiet studio in Ba Dinh district',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Studio', $response->json('parsed_filters.property_type'));
        $this->assertEquals('Ba Dinh', $response->json('parsed_filters.location_district'));
        $this->assertContains('quiet', $response->json('parsed_filters.keywords'));

        // Should return only 1 result matching Studio Ba Dinh
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Studio Ba Dinh', $response->json('data.0.title'));
    }

    /**
     * Test AI smart search fallback parser with English price range and property type.
     */
    public function test_ai_search_english_fallback_price_range_apartment(): void
    {
        config(['services.gemini.key' => null]);

        $response = $this->postJson('/api/v1/listings/ai-search', [
            'query' => 'apartment between 50 and 100 usd in hanoi',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Apartment', $response->json('parsed_filters.property_type'));
        $this->assertEquals('Hanoi', $response->json('parsed_filters.location_city'));
        $this->assertEquals(50, $response->json('parsed_filters.price_min'));
        $this->assertEquals(100, $response->json('parsed_filters.price_max'));

        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Apartment Tay Ho', $response->json('data.0.title'));
    }

    /**
     * Test traditional search filtering normalizes accented city names.
     */
    public function test_traditional_search_normalizes_accented_city_names(): void
    {
        // Querying for "Hà Nội" (accented) should normalize to "Hanoi" and return Hanoi listings
        $response = $this->getJson('/api/v1/listings?city=Hà Nội');

        $response->assertStatus(200);
        // There are 2 Hanoi listings in setUp (Studio Ba Dinh, Apartment Tay Ho)
        $this->assertCount(2, $response->json('data'));
        
        // Querying for "biệt thự" (accented) should normalize to "Villa"
        $response = $this->getJson('/api/v1/listings?type=biệt thự');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Villa Da Nang', $response->json('data.0.title'));
    }
}
