<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HealthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $checks = [
            'db'      => $this->checkDb(),
            'storage' => $this->checkStorage(),
            'cache'   => $this->checkCache(),
            'queue'   => $this->checkQueue(),
        ];

        $critical = ['db' => $checks['db'], 'storage' => $checks['storage'], 'cache' => $checks['cache']];
        $allOk = !in_array(false, $critical, true);

        $status = $allOk
            ? (($checks['queue'] === false) ? 'degraded' : 'ok')
            : 'fail';

        return response()->json([
            'status'    => $status,
            'checks'    => $checks,
            'timestamp' => now()->toIso8601String(),
            'version'   => config('app.version', '1.0.0'),
        ], $allOk ? 200 : 503);
    }

    private function checkDb(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function checkStorage(): bool
    {
        try {
            $name = 'health-' . Str::uuid() . '.tmp';
            Storage::disk('local')->put($name, 'ok');
            $exists = Storage::disk('local')->exists($name);
            Storage::disk('local')->delete($name);
            return $exists;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function checkCache(): bool
    {
        try {
            $key = 'health-' . Str::uuid();
            Cache::put($key, 'ok', 5);
            $val = Cache::get($key);
            Cache::forget($key);
            return $val === 'ok';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return bool|null  null = driver no soporta size (sync) o se omite para evitar bloqueo
     */
    private function checkQueue()
    {
        try {
            $driver = config('queue.default');
            if (in_array($driver, ['sync', 'null'], true)) {
                return null;
            }
            return is_int(\Illuminate\Support\Facades\Queue::size());
        } catch (\Throwable $e) {
            return false;
        }
    }
}
