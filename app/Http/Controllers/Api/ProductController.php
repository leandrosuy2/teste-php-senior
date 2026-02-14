<?php

namespace App\Http\Controllers\Api;

use App\Dto\ProductData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->get('per_page', 15)));
        $filters = array_filter([
            'category' => $request->get('category'),
            'status' => $request->get('status'),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
        ]);

        $paginator = $this->productService->paginate($perPage, $filters);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = ProductData::fromRequest($request->validated());
        $product = $this->productService->create($data);

        Log::info('Product created', ['product_id' => $product->id, 'sku' => $product->sku]);

        return response()->json(['data' => $product], 201);
    }

    public function show(int $id): JsonResponse
    {
        $ttl = min(120, max(60, (int) config('cache.ttl_seconds', 90)));
        $cacheKey = 'product:'.$id;

        $product = Cache::remember($cacheKey, $ttl, function () use ($id) {
            return $this->productService->findById($id);
        });

        if (! $product) {
            return response()->json(['message' => 'Produto não encontrado.'], 404);
        }

        return response()->json(['data' => $product]);
    }

    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $product = $this->productService->findById($id);
        if (! $product) {
            return response()->json(['message' => 'Produto não encontrado.'], 404);
        }

        $data = ProductData::fromRequest(array_merge($product->toArray(), $request->validated()));
        $product = $this->productService->update($product, $data);

        Log::info('Product updated', ['product_id' => $product->id]);

        return response()->json(['data' => $product]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = $this->productService->findById($id);
        if (! $product) {
            return response()->json(['message' => 'Produto não encontrado.'], 404);
        }

        $this->productService->delete($product);
        Log::info('Product deleted', ['product_id' => $id]);

        return response()->json(null, 204);
    }
}
