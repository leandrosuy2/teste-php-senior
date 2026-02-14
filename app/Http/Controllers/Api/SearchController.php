<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ElasticsearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    public function __construct(
        private ElasticsearchService $elasticsearch
    ) {}

    public function products(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageLimit = (int) config('cache.page_limit', 50);
        $useCache = $page <= $pageLimit;

        $params = [
            'q' => $request->get('q'),
            'category' => $request->get('category'),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'status' => $request->get('status'),
            'sort' => $request->get('sort', 'created_at'),
            'order' => $request->get('order', 'desc'),
            'page' => $page,
            'per_page' => min(100, max(1, (int) $request->get('per_page', 15))),
        ];

        $cacheKey = 'search:products:'.md5(serialize($params));
        $ttl = min(120, max(60, (int) config('cache.ttl_seconds', 90)));

        if (! $useCache) {
            $result = $this->elasticsearch->search($params);
        } elseif (config('cache.default') === 'redis') {
            $result = Cache::tags(['search:products'])->remember($cacheKey, $ttl, fn () => $this->elasticsearch->search($params));
        } else {
            $result = Cache::remember($cacheKey, $ttl, fn () => $this->elasticsearch->search($params));
        }

        return response()->json([
            'data' => $result['data'],
            'meta' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ],
        ]);
    }
}
