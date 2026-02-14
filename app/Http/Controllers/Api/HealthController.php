<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ElasticsearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __construct(
        private ElasticsearchService $elasticsearch
    ) {}

    public function __invoke(): JsonResponse
    {
        $start = microtime(true);

        $checks = [
            'mysql' => $this->checkMysql(),
            'redis' => $this->checkRedis(),
            'elasticsearch' => $this->checkElasticsearch(),
        ];

        $latencyMs = (int) round((microtime(true) - $start) * 1000);
        $healthy = collect($checks)->every(fn ($c) => $c['status'] === 'up');

        $payload = [
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toIso8601String(),
            'app' => config('app.name'),
            'environment' => config('app.env'),
            'checks' => $checks,
            'latency_ms' => $latencyMs,
        ];

        return response()->json($payload, $healthy ? 200 : 503);
    }

    private function checkMysql(): array
    {
        $start = microtime(true);
        try {
            DB::connection()->getPdo();
            $database = DB::connection()->getDatabaseName();
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => 'up',
                'latency_ms' => $latencyMs,
                'database' => $database,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'down',
                'latency_ms' => null,
                'message' => config('app.debug') ? $e->getMessage() : 'Connection failed',
            ];
        }
    }

    private function checkRedis(): array
    {
        $start = microtime(true);
        try {
            Redis::connection()->ping();
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => 'up',
                'latency_ms' => $latencyMs,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'down',
                'latency_ms' => null,
                'message' => config('app.debug') ? $e->getMessage() : 'Connection failed',
            ];
        }
    }

    private function checkElasticsearch(): array
    {
        $start = microtime(true);
        try {
            $client = $this->elasticsearch->getClient();
            $client->ping();
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            $clusterStatus = null;
            try {
                $health = $client->cluster()->health()->asArray();
                $clusterStatus = $health['status'] ?? null;
            } catch (\Throwable) {
                // ignora se não conseguir cluster health
            }

            $result = [
                'status' => 'up',
                'latency_ms' => $latencyMs,
            ];
            if ($clusterStatus !== null) {
                $result['cluster_status'] = $clusterStatus;
            }

            return $result;
        } catch (\Throwable $e) {
            return [
                'status' => 'down',
                'latency_ms' => null,
                'message' => config('app.debug') ? $e->getMessage() : 'Connection failed',
            ];
        }
    }
}
