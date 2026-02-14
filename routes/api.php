<?php

use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductImageController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::apiResource('products', ProductController::class)->parameters(['product' => 'id']);
Route::post('products/{id}/image', [ProductImageController::class, 'store'])->name('products.image');
Route::get('search/products', [SearchController::class, 'products'])->name('search.products');
