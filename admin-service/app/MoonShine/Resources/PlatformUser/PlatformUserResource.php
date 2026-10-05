<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser;

use App\Models\PlatformUser;
use App\MoonShine\Resources\BaseResource;
use App\MoonShine\Resources\PlatformUser\Pages\PlatformUserDetailPage;
use App\MoonShine\Resources\PlatformUser\Pages\PlatformUserFormPage;
use App\MoonShine\Resources\PlatformUser\Pages\PlatformUserIndexPage;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Пользователи платформы (auth_db.users, read-only проекция, пароль скрыт).
 *
 * @extends BaseResource<PlatformUser, PlatformUserIndexPage, null, PlatformUserDetailPage>
 */
#[Icon('users')]
final class PlatformUserResource extends BaseResource
{
    protected string $model = PlatformUser::class;

    protected string $column = 'name';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'Пользователи';
    }

    public function getUriKey(): string
    {
        return 'users';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            PlatformUserIndexPage::class,
            PlatformUserFormPage::class,
            PlatformUserDetailPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'name', 'email'];
    }
}
