<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(ElasticsearchService::class, function ($mock) {
            $mock->shouldReceive('createIndexIfNotExists')->andReturn(null);
            $mock->shouldReceive('indexProduct')->andReturn(null);
            $mock->shouldReceive('deleteProduct')->andReturn(null);
        });
    }

    public function test_product_is_active(): void
    {
        $product = Product::factory()->create(['status' => 'active']);
        $this->assertTrue($product->isActive());
    }

    public function test_product_is_inactive(): void
    {
        $product = Product::factory()->create(['status' => 'inactive']);
        $this->assertFalse($product->isActive());
    }

    public function test_product_casts_price_as_decimal(): void
    {
        $product = Product::factory()->create(['price' => 19.99]);
        $this->assertSame('19.99', (string) $product->price);
    }
}
