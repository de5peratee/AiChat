<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Вся бизнес-логика auth (TICKET-003). Контроллеры только вызывают и отдают Resource.
 */
final class AuthService
{
    /** Абилити, выдаваемые каждому API-токену. */
    public const TOKEN_ABILITIES = ['chat:write', 'world:manage'];

    /**
     * @param  array{name: string, email: string, password: string}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data, ?string $ip): array
    {
        $user = DB::transaction(function () use ($data, $ip): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->refresh(); // подтянуть DB-дефолты (plan/age_confirmed/is_admin) для ответа
            $this->log($user, 'register', $ip);

            return $user;
        });

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    /**
     * @return array{user: User, token: string}
     */
    public function login(string $email, string $password, ?string $ip): array
    {
        $user = User::where('email', $email)->first();
        if ($user === null || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }
        $this->log($user, 'login', $ip);

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    /** Токен с abilities и протуханием +30 дней (см. тикет: Sanctum expiry 30д). */
    public function issueToken(User $user): string
    {
        return $user->createToken('api', self::TOKEN_ABILITIES, now()->addDays(30))->plainTextToken;
    }

    /** Поиск юзера по Bearer-токену для gateway-introspect (GET /internal/me). */
    public function userFromBearerToken(?string $bearerToken): ?User
    {
        if ($bearerToken === null || $bearerToken === '') {
            return null;
        }
        $token = PersonalAccessToken::findToken($bearerToken);
        if ($token === null || ($token->expires_at !== null && $token->expires_at->isPast())) {
            return null;
        }
        $token->forceFill(['last_used_at' => now()])->save();

        /** @var User|null */
        return $token->tokenable;
    }

    private function log(User $user, string $action, ?string $ip): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip' => $ip,
        ]);
    }
}
