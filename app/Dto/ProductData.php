<?php

namespace App\Dto;

final class ProductData
{
    public function __construct(
        public readonly string $sku,
        public readonly string $name,
        public readonly ?string $description,
        public readonly float $price,
        public readonly ?string $category,
        public readonly string $status = 'active',
        public readonly ?string $imageUrl = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            sku: $data['sku'] ?? '',
            name: $data['name'] ?? '',
            description: $data['description'] ?? null,
            price: (float) ($data['price'] ?? 0),
            category: $data['category'] ?? null,
            status: $data['status'] ?? 'active',
            imageUrl: $data['image_url'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'category' => $this->category,
            'status' => $this->status,
            'image_url' => $this->imageUrl,
        ];
    }
}
