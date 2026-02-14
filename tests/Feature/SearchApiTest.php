<?php

namespace Tests\Feature;

use App\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(ElasticsearchService::class, function ($mock) {
            $mock->shouldReceive('createIndexIfNotExists')->andReturn(null);
            $mock->shouldReceive('search')->andReturn([
                'data' => [['id' => 1, 'name' => 'Produto', 'price' => 100]],
                'total' => 1,
                'per_page' => 15,
                'current_page' => 1,
                'last_page' => 1,
            ]);
        });
    }

    public function test_search_products_returns_json(): void
    {
        $response = $this->getJson('/api/search/products?q=test');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta' => ['total', 'per_page', 'current_page', 'last_page']]);
    }

    public function test_search_products_accepts_filters(): void
    {
        $response = $this->getJson('/api/search/products?category=Eletrônicos&min_price=100');

        $response->assertStatus(200);
    }
}
