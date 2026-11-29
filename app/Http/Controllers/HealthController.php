<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Readiness probe: verifies the application can reach its dependencies.
 * Liveness is served by Laravel's built-in `/up` route.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn () => DB::connection()->select('SELECT 1')),
            'cache' => $this->check(function () {
                $key = 'health:'.Str::random(8);
                Cache::put($key, true, 10);
                $ok = Cache::pull($key) === true;
                throw_unless($ok, new \RuntimeException('Cache round-trip failed'));
            }),
        ];

        $healthy = collect($checks)->every(fn (array $check) => $check['status'] === 'ok');

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'environment' => app()->environment(),
            'timestamp' => now()->toIso8601ZuluString(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    /**
     * @return array{status: string, latency_ms: float, error?: string}
     */
    private function check(callable $probe): array
    {
        $start = hrtime(true);

        try {
            $probe();

            return ['status' => 'ok', 'latency_ms' => $this->elapsed($start)];
        } catch (Throwable $e) {
            report($e);

            return ['status' => 'fail', 'latency_ms' => $this->elapsed($start), 'error' => class_basename($e)];
        }
    }

    private function elapsed(int $start): float
    {
        return round((hrtime(true) - $start) / 1e6, 2);
    }
}
