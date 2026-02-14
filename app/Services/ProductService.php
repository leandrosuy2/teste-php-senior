<?php

namespace App\Services;

use App\Dto\ProductData;
use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function __construct(
        private ProductRepository $repository
    ) {}

    public function findById(int $id): ?Product
    {
        return $this->repository->findById($id);
    }

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage, $filters);
    }

    public function create(ProductData $data): Product
    {
        $attributes = array_filter($data->toArray(), fn ($v) => $v !== null);
        $attributes['status'] = $attributes['status'] ?? 'active';

        return $this->repository->create($attributes);
    }

    public function update(Product $product, ProductData $data): Product
    {
        $attributes = array_filter($data->toArray(), fn ($v) => $v !== null);

        return $this->repository->update($product, $attributes);
    }

    public function delete(Product $product): bool
    {
        return $this->repository->delete($product);
    }

    public function updateImageUrl(Product $product, string $url): Product
    {
        return $this->repository->update($product, ['image_url' => $url]);
    }
}
