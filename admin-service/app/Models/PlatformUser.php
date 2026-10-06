<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Read-only проекция users из auth_db (пароль скрыт) + связи для админки:
 * персоны, чаты, баланс и журнал кредитов.
 */
final class PlatformUser extends Model
{
    protected $connection = 'auth_db';

    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = ['email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['age_confirmed' => 'boolean', 'is_admin' => 'boolean', 'created_at' => 'immutable_datetime', 'password' => 'hashed'];
    }

    /** @return HasMany<UserPersonaRecord, $this> */
    public function userPersonas(): HasMany
    {
        return $this->hasMany(UserPersonaRecord::class, 'user_id');
    }

    /** @return HasMany<ChatRecord, $this> */
    public function chats(): HasMany
    {
        return $this->hasMany(ChatRecord::class, 'user_id');
    }

    /** @return HasOne<CreditBalanceRecord, $this> */
    public function creditBalance(): HasOne
    {
        return $this->hasOne(CreditBalanceRecord::class, 'user_id');
    }

    /** @return HasMany<CreditsLedgerRecord, $this> */
    public function creditsLedger(): HasMany
    {
        return $this->hasMany(CreditsLedgerRecord::class, 'user_id');
    }

    public function getUserPersonasCountAttribute(): int
    {
        return $this->userPersonas()->count();
    }

    public function getChatsCountAttribute(): int
    {
        return $this->chats()->count();
    }

    public function getCreditsBalanceAttribute(): int
    {
        return (int) ($this->creditBalance()->value('balance') ?? 0);
    }

    /** Последние 5 движений кредитов — текстом для карточки пользователя. */
    public function getRecentLedgerAttribute(): string
    {
        $rows = $this->creditsLedger()->orderByDesc('id')->limit(5)->get();
        if ($rows->isEmpty()) {
            return 'Движений нет';
        }

        return $rows
            ->map(fn (CreditsLedgerRecord $row): string => sprintf(
                '%s: %+d — %s (баланс %d)',
                $row->created_at?->format('d.m.Y H:i') ?? '—',
                (int) $row->delta,
                (string) $row->reason,
                (int) $row->balance_after,
            ))
            ->implode("\n");
    }

    /** Последние 3 чата пользователя — текстом для карточки. */
    public function getRecentChatsAttribute(): string
    {
        $rows = $this->chats()->orderByDesc('id')->limit(3)->get();
        if ($rows->isEmpty()) {
            return 'Чатов нет';
        }

        return $rows
            ->map(fn (ChatRecord $chat): string => sprintf(
                '#%d «%s»%s',
                (int) $chat->getKey(),
                (string) $chat->title,
                $chat->is_archived ? ' (архив)' : '',
            ))
            ->implode("\n");
    }
}
