<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\AdminUser;
use App\Models\AiRequestRecord;
use App\Models\ChatRecord;
use App\Models\CreditsLedgerRecord;
use App\Models\PlatformUser;
use App\Models\ReportRecord;
use App\Models\WorldRecord;
use App\Services\AdminActivityLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Автоматический аудит изменений управляемых сущностей админки.
 * Кредиты и жалобы логируются явно в контроллерах (доменные операции).
 */
final class AdminActivityObserver
{
    /** @var array<class-string, string> */
    private const LABELS = [
        AdminUser::class => 'администратор',
        PlatformUser::class => 'пользователь',
        WorldRecord::class => 'мир',
        ChatRecord::class => 'чат',
        ReportRecord::class => 'жалоба',
    ];

    private const EXCLUDED = [AiRequestRecord::class, CreditsLedgerRecord::class];

    public function __construct(private readonly AdminActivityLogger $logger) {}

    public function created(Model $model): void
    {
        if ($this->skip($model)) {
            return;
        }
        $this->write('created', $model);
    }

    public function updated(Model $model): void
    {
        if ($this->skip($model)) {
            return;
        }

        $changed = array_keys($model->getChanges());
        $changed = array_values(array_diff($changed, ['updated_at']));
        if ($changed === []) {
            return;
        }

        // Смена пароля пользователя и статусы жалоб логируются явно контроллерами
        if ($model instanceof PlatformUser && $changed === ['password']) {
            return;
        }
        if ($model instanceof ReportRecord && $changed === ['status']) {
            return;
        }

        $this->write('updated', $model, ['changed' => $changed]);
    }

    public function deleted(Model $model): void
    {
        if ($this->skip($model)) {
            return;
        }
        $this->write('deleted', $model);
    }

    private function skip(Model $model): bool
    {
        return in_array($model::class, self::EXCLUDED, true);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function write(string $event, Model $model, array $meta = []): void
    {
        $label = self::LABELS[$model::class] ?? class_basename($model);
        $verb = match ($event) {
            'created' => 'Создан',
            'updated' => 'Изменён',
            'deleted' => 'Удалён',
            default => $event,
        };

        $this->logger->log(
            $event,
            sprintf('%s %s #%d', $verb, $label, (int) $model->getKey()),
            $model,
            $meta,
        );
    }
}
