<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\ElasticsearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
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

    public function test_can_create_product(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => 'SKU-TEST-001',
            'name' => 'Produto Teste',
            'description' => 'Descrição',
            'price' => 99.90,
            'category' => 'Teste',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.sku', 'SKU-TEST-001')
            ->assertJsonPath('data.name', 'Produto Teste')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('products', ['sku' => 'SKU-TEST-001']);
    }

    public function test_create_product_validates_required_fields(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => 'A',
            'name' => 'Ab',
            'price' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'price']);
    }

    public function test_can_update_product(): void
    {
        $product = Product::factory()->create(['name' => 'Original']);

        $response = $this->putJson("/api/products/{$product->id}", [
            'name' => 'Atualizado',
        ]);

        $response->assertStatus(200)->assertJsonPath('data.name', 'Atualizado');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Atualizado']);
    }

    public function test_can_show_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)->assertJsonPath('data.id', $product->id);
    }

    public function test_show_product_returns_404_when_not_found(): void
    {
        $response = $this->getJson('/api/products/99999');
        $response->assertStatus(404);
    }

    public function test_can_delete_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(204);
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_can_list_products_paginated(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/products?per_page=2');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2);
    }
}
