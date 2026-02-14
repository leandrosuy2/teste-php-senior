<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use App\Services\StorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private StorageService $storageService
    ) {}

    public function store(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
        ], [
            'image.required' => 'O arquivo de imagem é obrigatório.',
            'image.image' => 'O arquivo deve ser uma imagem.',
            'image.max' => 'A imagem não pode ter mais de 5MB.',
        ]);

        $product = $this->productService->findById($id);
        if (! $product) {
            return response()->json(['message' => 'Produto não encontrado.'], 404);
        }

        $file = $request->file('image');
        $url = $this->storageService->putProductImage($id, $file);
        $product = $this->productService->updateImageUrl($product, $url);

        return response()->json(['data' => $product]);
    }
}
