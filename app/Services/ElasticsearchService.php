<?php

namespace App\Services;

use App\Models\Product;
use Elastic\Elasticsearch\Client as ElasticClient;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Support\Facades\Log;

class ElasticsearchService
{
    private ?ElasticClient $client = null;

    public function __construct()
    {
        $host = config('elasticsearch.host', 'localhost:9200');
        $scheme = str_contains($host, 'localhost') ? 'http' : 'http';
        $this->client = ClientBuilder::create()
            ->setHosts([$scheme.'://'.$host])
            ->build();
    }

    public function getClient(): ElasticClient
    {
        return $this->client;
    }

    public function getIndexName(): string
    {
        return config('elasticsearch.index', 'products');
    }

    public function createIndexIfNotExists(): void
    {
        $index = $this->getIndexName();
        try {
            $this->client->indices()->create([
                'index' => $index,
                'body' => [
                    'mappings' => [
                        'properties' => [
                            'id' => ['type' => 'integer'],
                            'sku' => ['type' => 'keyword'],
                            'name' => ['type' => 'text'],
                            'description' => ['type' => 'text'],
                            'price' => ['type' => 'float'],
                            'category' => ['type' => 'keyword'],
                            'status' => ['type' => 'keyword'],
                            'created_at' => ['type' => 'date'],
                            'updated_at' => ['type' => 'date'],
                        ],
                    ],
                ],
            ]);
            Log::info('Elasticsearch index created', ['index' => $index]);
        } catch (\Elastic\Elasticsearch\Exception\ClientResponseException $e) {
            $status = $e->getResponse()->getStatusCode();
            $msg = $e->getMessage();
            if ($status !== 400 || ! str_contains($msg, 'resource_already_exists')) {
                Log::error('Elasticsearch create index failed', ['error' => $e->getMessage(), 'index' => $index]);
                throw $e;
            }
        } catch (\Throwable $e) {
            Log::error('Elasticsearch create index failed', ['error' => $e->getMessage(), 'index' => $index]);
            throw $e;
        }
    }

    public function indexProduct(Product $product): void
    {
        $this->createIndexIfNotExists();
        $this->client->index([
            'index' => $this->getIndexName(),
            'id' => (string) $product->id,
            'body' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'description' => $product->description,
                'price' => (float) $product->price,
                'category' => $product->category,
                'status' => $product->status,
                'created_at' => $product->created_at?->toIso8601String(),
                'updated_at' => $product->updated_at?->toIso8601String(),
            ],
        ]);
        Log::debug('Product indexed in Elasticsearch', ['product_id' => $product->id]);
    }

    public function deleteProduct(int $productId): void
    {
        try {
            $this->client->delete([
                'index' => $this->getIndexName(),
                'id' => (string) $productId,
            ]);
            Log::debug('Product deleted from Elasticsearch', ['product_id' => $productId]);
        } catch (\Elastic\Elasticsearch\Exception\ClientResponseException $e) {
            if ($e->getResponse()->getStatusCode() !== 404) {
                Log::warning('Elasticsearch delete failed', ['product_id' => $productId, 'error' => $e->getMessage()]);
            }
        }
    }

    public function search(array $params): array
    {
        $this->createIndexIfNotExists();
        $index = $this->getIndexName();
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($params['per_page'] ?? 15)));
        $from = ($page - 1) * $perPage;

        $body = ['from' => $from, 'size' => $perPage];

        $must = [];
        $filter = [];

        if (! empty($params['q'])) {
            $must[] = [
                'multi_match' => [
                    'query' => $params['q'],
                    'fields' => ['name^2', 'description'],
                    'fuzziness' => 'AUTO',
                ],
            ];
        }

        if (! empty($params['category'])) {
            $filter[] = ['term' => ['category' => $params['category']]];
        }
        if (! empty($params['status'])) {
            $filter[] = ['term' => ['status' => $params['status']]];
        }
        if (isset($params['min_price'])) {
            $filter[] = ['range' => ['price' => ['gte' => (float) $params['min_price']]]];
        }
        if (isset($params['max_price'])) {
            $filter[] = ['range' => ['price' => ['lte' => (float) $params['max_price']]]];
        }

        if (! empty($must)) {
            $body['query'] = ['bool' => ['must' => $must]];
        }
        if (! empty($filter)) {
            $body['query'] = $body['query'] ?? ['bool' => []];
            $body['query']['bool']['filter'] = $filter;
        }
        if (empty($body['query'])) {
            $body['query'] = ['match_all' => (object) []];
        }

        $sortField = $params['sort'] ?? 'created_at';
        $sortOrder = ($params['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $body['sort'] = [$sortField => $sortOrder];

        $response = $this->client->search([
            'index' => $index,
            'body' => $body,
        ])->asArray();

        $hits = $response['hits'] ?? [];
        $total = $hits['total']['value'] ?? 0;
        $hitsList = $hits['hits'] ?? [];

        return [
            'data' => array_map(fn ($hit) => array_merge($hit['_source'], ['id' => (int) $hit['_id']]), $hitsList),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => $perPage > 0 ? (int) ceil($total / $perPage) : 1,
        ];
    }
}
