<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Concerns;

use MoonShine\Support\Enums\Color;

/**
 * Русские подписи и цвета статусов для полей админки:
 * значения в БД остаются техническими, админ видит понятный текст.
 */
trait TranslatesAdminValues
{
    protected function reportStatus(string $value): string
    {
        return match ($value) {
            'open' => 'Открыта',
            'approved' => 'Принята',
            'rejected' => 'Отклонена',
            default => $value,
        };
    }

    protected function reportStatusColor(string $value): Color
    {
        return match ($value) {
            'open' => Color::WARNING,
            'approved' => Color::SUCCESS,
            'rejected' => Color::ERROR,
            default => Color::GRAY,
        };
    }

    protected function moderationFlag(string $value): string
    {
        return match ($value) {
            'hate' => 'Вражда',
            'sexual' => 'Сексуальное',
            'violence' => 'Насилие',
            'self-harm' => 'Самоповреждение',
            'spam' => 'Спам',
            'other' => 'Другое',
            default => $value,
        };
    }

    protected function moderationFlagColor(string $value): Color
    {
        return match ($value) {
            'hate', 'sexual', 'violence', 'self-harm' => Color::ERROR,
            'spam' => Color::WARNING,
            default => Color::GRAY,
        };
    }

    protected function moderationAction(string $value): string
    {
        return match ($value) {
            'allow' => 'Пропущено',
            'warn' => 'Предупреждение',
            'block' => 'Заблокировано',
            default => $value,
        };
    }

    protected function moderationActionColor(string $value): Color
    {
        return match ($value) {
            'block' => Color::ERROR,
            'warn' => Color::WARNING,
            default => Color::SUCCESS,
        };
    }

    protected function worldGenre(string $value): string
    {
        return match ($value) {
            'fantasy' => 'Фэнтези',
            'scifi' => 'Фантастика',
            'cyberpunk' => 'Киберпанк',
            'horror' => 'Хоррор',
            'romance' => 'Романтика',
            'history' => 'История',
            'custom' => 'Свой',
            default => $value,
        };
    }

    protected function worldGenreColor(string $value): Color
    {
        return match ($value) {
            'fantasy' => Color::PRIMARY,
            'scifi' => Color::INFO,
            'cyberpunk' => Color::SECONDARY,
            'horror' => Color::ERROR,
            'romance' => Color::PINK,
            default => Color::GRAY,
        };
    }

    protected function worldVisibility(string $value): string
    {
        return match ($value) {
            'public' => 'Публичный',
            'private' => 'Приватный',
            'unlisted' => 'По ссылке',
            default => $value,
        };
    }

    protected function worldVisibilityColor(string $value): Color
    {
        return match ($value) {
            'public' => Color::SUCCESS,
            'unlisted' => Color::WARNING,
            default => Color::GRAY,
        };
    }

    protected function aiStatus(string $value): string
    {
        return match ($value) {
            'ok' => 'Успех',
            'error' => 'Ошибка',
            'pending' => 'В обработке',
            'fallback' => 'Резервный ответ',
            default => $value,
        };
    }

    protected function aiStatusColor(string $value): Color
    {
        return match ($value) {
            'ok' => Color::SUCCESS,
            'error' => Color::ERROR,
            'pending' => Color::WARNING,
            default => Color::WARNING,
        };
    }

    protected function activityAction(string $value): string
    {
        return match ($value) {
            'created' => 'Создание',
            'updated' => 'Изменение',
            'deleted' => 'Удаление',
            'report_approved' => 'Жалоба принята',
            'report_rejected' => 'Жалоба отклонена',
            'report_reopened' => 'Жалоба возвращена',
            'credits_topup' => 'Начисление кредитов',
            'password_reset' => 'Сброс пароля',
            'cache_cleared' => 'Очистка кеша',
            'ai_provider_created' => 'Провайдер добавлен',
            'ai_provider_updated' => 'Провайдер изменён',
            'ai_provider_toggled' => 'Провайдер вкл/выкл',
            'ai_provider_default' => 'Провайдер сделан дефолтным',
            'ai_provider_pinged' => 'Пинг провайдера',
            'ai_provider_deleted' => 'Провайдер удалён',
            'ai_providers_cache_cleared' => 'Кеш реестра очищен',
            default => $value,
        };
    }

    protected function activityActionColor(string $value): Color
    {
        return match ($value) {
            'created' => Color::SUCCESS,
            'updated' => Color::PRIMARY,
            'deleted' => Color::ERROR,
            'report_approved' => Color::WARNING,
            'report_rejected' => Color::ERROR,
            'report_reopened' => Color::INFO,
            'credits_topup' => Color::SUCCESS,
            'password_reset' => Color::WARNING,
            'cache_cleared' => Color::SECONDARY,
            'ai_provider_created' => Color::SUCCESS,
            'ai_provider_updated' => Color::PRIMARY,
            'ai_provider_toggled' => Color::WARNING,
            'ai_provider_default' => Color::INFO,
            'ai_provider_pinged' => Color::SECONDARY,
            'ai_provider_deleted' => Color::ERROR,
            'ai_providers_cache_cleared' => Color::SECONDARY,
            default => Color::GRAY,
        };
    }

    protected function providerDriver(string $value): string
    {
        return match ($value) {
            'openai' => 'OpenAI',
            'openai_compatible' => 'OpenAI-совместимый',
            'ollama' => 'Ollama',
            'fake' => 'Fake (dev)',
            default => $value,
        };
    }

    protected function providerDriverColor(string $value): Color
    {
        return match ($value) {
            'openai' => Color::SUCCESS,
            'openai_compatible' => Color::INFO,
            'ollama' => Color::SECONDARY,
            'fake' => Color::GRAY,
            default => Color::GRAY,
        };
    }

    protected function creditRefType(?string $value): string
    {
        return match ($value) {
            'admin' => 'Администратор',
            'chat' => 'Чат',
            'message' => 'Сообщение',
            'image' => 'Изображение',
            'subscription' => 'Подписка',
            null, '' => '—',
            default => $value,
        };
    }
}
