<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $fixed = [
            ['sku' => 'SKU-001', 'name' => 'Notebook Pro', 'description' => 'Notebook 15 polegadas', 'price' => 3999.90, 'category' => 'Eletrônicos', 'status' => 'active'],
            ['sku' => 'SKU-002', 'name' => 'Mouse Wireless', 'description' => 'Mouse ergonômico sem fio', 'price' => 89.90, 'category' => 'Acessórios', 'status' => 'active'],
            ['sku' => 'SKU-003', 'name' => 'Teclado Mecânico', 'description' => 'Teclado mecânico RGB', 'price' => 450.00, 'category' => 'Acessórios', 'status' => 'active'],
            ['sku' => 'SKU-004', 'name' => 'Monitor Full HD', 'description' => 'Monitor 27 polegadas', 'price' => 1299.00, 'category' => 'Eletrônicos', 'status' => 'active'],
            ['sku' => 'SKU-005', 'name' => 'Webcam HD', 'description' => 'Webcam para reuniões', 'price' => 299.90, 'category' => 'Eletrônicos', 'status' => 'inactive'],
        ];

        foreach ($fixed as $data) {
            Product::firstOrCreate(
                ['sku' => $data['sku']],
                array_merge($data, ['status' => $data['status'] ?? 'active'])
            );
        }

        Product::factory()->count(45)->create();
    }
}
