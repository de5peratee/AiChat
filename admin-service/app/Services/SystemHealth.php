<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Состояние системы: внешние сервисы, БД, Redis, очередь, failed jobs, диск, кеш.
 * Все проверки реальные; результат кешируется на 30 секунд.
 */
final class SystemHealth
{
    public const OK = 'healthy';

    public const WARNING = 'warning';

    public const CRITICAL = 'critical';

    private const TTL = 30;

    /**
     * @return list<array{key:string,label:string,status:string,value:string,detail:string,ms:?int}>
     */
    public function checks(bool $fresh = false): array
    {
        if ($fresh) {
            return $this->run();
        }

        return Cache::remember('admin.health', self::TTL, fn (): array => $this->run());
    }

    /**
     * @param  list<array{status:string}>  $checks
     */
    public function overall(array $checks): string
    {
        $statuses = array_column($checks, 'status');
        if (in_array(self::CRITICAL, $statuses, true)) {
            return self::CRITICAL;
        }
        if (in_array(self::WARNING, $statuses, true)) {
            return self::WARNING;
        }

        return self::OK;
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    public function checkByKey(string $key): ?array
    {
        foreach ($this->checks() as $check) {
            if ($check['key'] === $key) {
                return $check;
            }
        }

        return null;
    }

    /**
     * @return list<array{key:string,label:string,status:string,value:string,detail:string,ms:?int}>
     */
    private function run(): array
    {
        $checks = [
            ...$this->services(),
            ...$this->databases(),
            $this->redis(),
            $this->queue(),
            $this->failedJobs(),
            $this->storage(),
            $this->mediaStorage(),
            $this->cache(),
        ];

        $checks = array_map(function (array $check): array {
            $check['group'] = $this->groupFor($check['key']);

            return $check;
        }, $checks);

        // Проблемы — наверх: админ должен видеть их сразу
        usort($checks, fn (array $a, array $b): int => $this->rank($a['status']) <=> $this->rank($b['status']));

        return $checks;
    }

    /**
     * @param  list<array{status:string}>  $checks
     * @return array{healthy:int,warning:int,critical:int,total:int,problems:int}
     */
    public function summary(array $checks): array
    {
        $statuses = array_column($checks, 'status');

        return [
            'healthy' => count(array_filter($statuses, fn (string $s): bool => $s === self::OK)),
            'warning' => count(array_filter($statuses, fn (string $s): bool => $s === self::WARNING)),
            'critical' => count(array_filter($statuses, fn (string $s): bool => $s === self::CRITICAL)),
            'total' => count($statuses),
            'problems' => count(array_filter($statuses, fn (string $s): bool => $s !== self::OK)),
        ];
    }

    private function rank(string $status): int
    {
        return match ($status) {
            self::CRITICAL => 0,
            self::WARNING => 1,
            default => 2,
        };
    }

    private function groupFor(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'service_') => 'Внешние сервисы',
            str_starts_with($key, 'db_') => 'Базы данных',
            in_array($key, ['redis', 'queue', 'failed_jobs'], true) => 'Очередь и инфраструктура',
            default => 'Хранилище и кеш',
        };
    }

    /**
     * @return list<array{key:string,label:string,status:string,value:string,detail:string,ms:?int}>
     */
    private function services(): array
    {
        $services = [
            'auth' => ['Сервис авторизации', config('services.auth_url')],
            'world' => ['Сервис миров', config('services.world_url')],
            'chat' => ['Сервис чатов', config('services.chat_url')],
            'ai' => ['AI-оркестратор', config('services.ai_url')],
            'realtime' => ['Realtime (Reverb)', config('services.realtime_url')],
        ];

        $checks = [];
        foreach ($services as $key => [$label, $url]) {
            $checks[] = $this->httpCheck('service_'.$key, $label, rtrim((string) $url, '/').'/health');
        }

        return $checks;
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function httpCheck(string $key, string $label, string $url): array
    {
        $started = microtime(true);

        try {
            $response = Http::timeout(3)->acceptJson()->get($url);
            $ms = (int) round((microtime(true) - $started) * 1000);
            $ok = $response->successful() && ($response->json('status') ?? 'ok') === 'ok';

            return [
                'key' => $key,
                'label' => $label,
                'status' => $ok ? self::OK : self::CRITICAL,
                'value' => $ok ? 'Доступен' : 'HTTP '.$response->status(),
                'detail' => $url,
                'ms' => $ms,
            ];
        } catch (Throwable $e) {
            return [
                'key' => $key,
                'label' => $label,
                'status' => self::CRITICAL,
                'value' => 'Недоступен',
                'detail' => $e->getMessage(),
                'ms' => null,
            ];
        }
    }

    /**
     * @return list<array{key:string,label:string,status:string,value:string,detail:string,ms:?int}>
     */
    private function databases(): array
    {
        $targets = [
            'db_admin' => [config('database.default'), 'БД админки'],
            'db_chat' => ['chat_db', 'БД чатов'],
            'db_ai' => ['ai_db', 'БД AI/кредитов'],
            'db_auth' => ['auth_db', 'БД пользователей'],
            'db_world' => ['world_db', 'БД миров'],
        ];

        $checks = [];
        foreach ($targets as $key => [$connection, $label]) {
            $started = microtime(true);
            try {
                DB::connection($connection)->select('SELECT 1');
                $checks[] = [
                    'key' => $key,
                    'label' => $label,
                    'status' => self::OK,
                    'value' => 'Доступна',
                    'detail' => (string) $connection,
                    'ms' => (int) round((microtime(true) - $started) * 1000),
                ];
            } catch (Throwable $e) {
                $checks[] = [
                    'key' => $key,
                    'label' => $label,
                    'status' => self::CRITICAL,
                    'value' => 'Ошибка',
                    'detail' => mb_strimwidth($e->getMessage(), 0, 160, '…'),
                    'ms' => null,
                ];
            }
        }

        return $checks;
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function redis(): array
    {
        $started = microtime(true);
        try {
            Redis::connection()->ping();

            return [
                'key' => 'redis',
                'label' => 'Redis',
                'status' => self::OK,
                'value' => 'PONG',
                'detail' => (string) config('database.redis.default.host').':'.config('database.redis.default.port'),
                'ms' => (int) round((microtime(true) - $started) * 1000),
            ];
        } catch (Throwable $e) {
            return [
                'key' => 'redis',
                'label' => 'Redis',
                'status' => self::CRITICAL,
                'value' => 'Недоступен',
                'detail' => $e->getMessage(),
                'ms' => null,
            ];
        }
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function queue(): array
    {
        try {
            $connection = Redis::connection();
            $pending = (int) $connection->llen('queues:default');
            $delayed = (int) $connection->zcard('queues:default:delayed');
            $reserved = (int) $connection->zcard('queues:default:reserved');

            // У каждого сервиса свой префикс Redis, поэтому ищем ключи Horizon без префикса
            $horizonKeys = $this->keysWithoutPrefix($connection, '*horizon:*');

            $status = $horizonKeys !== [] ? self::OK : self::WARNING;

            return [
                'key' => 'queue',
                'label' => 'Очередь и воркеры',
                'status' => $status,
                'value' => "в очереди: {$pending}, отложено: {$delayed}, в работе: {$reserved}",
                'detail' => $horizonKeys !== []
                    ? 'Horizon: ключей '.count($horizonKeys)
                    : 'Horizon не обнаружен (профиль sprint2 не запущен?)',
                'ms' => null,
            ];
        } catch (Throwable $e) {
            return [
                'key' => 'queue',
                'label' => 'Очередь и воркеры',
                'status' => self::WARNING,
                'value' => 'Нет данных',
                'detail' => $e->getMessage(),
                'ms' => null,
            ];
        }
    }

    /**
     * KEYS с временным снятием префикса соединения — видим ключи всех сервисов.
     *
     * @return list<string>
     */
    private function keysWithoutPrefix(mixed $connection, string $pattern): array
    {
        if (! class_exists(\Redis::class)) {
            return [];
        }

        try {
            $client = $connection->client();
            if (! method_exists($client, 'getOption') || ! method_exists($client, 'setOption')) {
                return [];
            }

            $prefix = $client->getOption(\Redis::OPT_PREFIX);
            $client->setOption(\Redis::OPT_PREFIX, '');
            try {
                $keys = $client->keys($pattern);
            } finally {
                $client->setOption(\Redis::OPT_PREFIX, $prefix);
            }

            return is_array($keys) ? $keys : [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function failedJobs(): array
    {
        try {
            $count = (int) DB::connection('chat_db')->table('failed_jobs')->count();
            $latest = DB::connection('chat_db')->table('failed_jobs')->orderByDesc('failed_at')->limit(1)->value('failed_at');

            return [
                'key' => 'failed_jobs',
                'label' => 'Failed jobs (chat-service)',
                'status' => $count === 0 ? self::OK : self::WARNING,
                'value' => (string) $count,
                'detail' => $count === 0 ? 'Сбоев нет' : 'Последний: '.$latest,
                'ms' => null,
            ];
        } catch (Throwable $e) {
            return [
                'key' => 'failed_jobs',
                'label' => 'Failed jobs (chat-service)',
                'status' => self::WARNING,
                'value' => 'Нет данных',
                'detail' => $e->getMessage(),
                'ms' => null,
            ];
        }
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function storage(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        if ($free === false || $total === false || $total <= 0) {
            return [
                'key' => 'storage',
                'label' => 'Диск (storage)',
                'status' => self::WARNING,
                'value' => 'Нет данных',
                'detail' => $path,
                'ms' => null,
            ];
        }

        $percentFree = round($free / $total * 100, 1);
        $status = $percentFree < 5 ? self::CRITICAL : ($percentFree < 15 ? self::WARNING : self::OK);

        return [
            'key' => 'storage',
            'label' => 'Диск (storage)',
            'status' => $status,
            'value' => $percentFree.'% свободно',
            'detail' => round($free / 1073741824, 1).' ГБ из '.round($total / 1073741824, 1).' ГБ',
            'ms' => null,
        ];
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function mediaStorage(): array
    {
        $started = microtime(true);
        try {
            $disk = (string) config('filesystems.default', 'local');
            $probe = 'health/probe-'.time().'.txt';
            \Illuminate\Support\Facades\Storage::disk($disk)->put($probe, 'ok');
            $ok = \Illuminate\Support\Facades\Storage::disk($disk)->exists($probe);
            \Illuminate\Support\Facades\Storage::disk($disk)->delete($probe);
            $ms = (int) round((microtime(true) - $started) * 1000);

            return [
                'key' => 'media_storage',
                'label' => 'Медиа-хранилище ('.$disk.')',
                'status' => $ok ? self::OK : self::CRITICAL,
                'value' => $ok ? 'Запись/чтение ok' : 'Нет доступа',
                'detail' => $ok ? "диск {$disk}, {$ms} мс" : 'проверьте S3/MinIO и AWS_* env',
                'ms' => $ms,
            ];
        } catch (\Throwable $e) {
            return [
                'key' => 'media_storage',
                'label' => 'Медиа-хранилище',
                'status' => self::CRITICAL,
                'value' => 'Ошибка',
                'detail' => mb_substr($e->getMessage(), 0, 200),
                'ms' => null,
            ];
        }
    }

    /**
     * @return array{key:string,label:string,status:string,value:string,detail:string,ms:?int}
     */
    private function cache(): array
    {
        $key = 'admin_health_probe';
        $started = microtime(true);

        try {
            Cache::put($key, 'ok', 5);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);

            return [
                'key' => 'cache',
                'label' => 'Кеш',
                'status' => $ok ? self::OK : self::WARNING,
                'value' => $ok ? 'Работает' : 'Нет записи/чтения',
                'detail' => 'store: '.config('cache.default'),
                'ms' => (int) round((microtime(true) - $started) * 1000),
            ];
        } catch (Throwable $e) {
            return [
                'key' => 'cache',
                'label' => 'Кеш',
                'status' => self::CRITICAL,
                'value' => 'Ошибка',
                'detail' => $e->getMessage(),
                'ms' => null,
            ];
        }
    }
}
