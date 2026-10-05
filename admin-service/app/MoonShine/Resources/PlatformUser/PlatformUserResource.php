<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\PlatformUser;

use App\Models\PlatformUser;
use App\MoonShine\Resources\PlatformUser\Pages\PlatformUserDetailPage;
use App\MoonShine\Resources\PlatformUser\Pages\PlatformUserFormPage;
use App\MoonShine\Resources\PlatformUser\Pages\PlatformUserIndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Пользователи платформы (auth_db.users, read-only проекция, пароль скрыт).
 *
 * @extends ModelResource<PlatformUser, PlatformUserIndexPage, null, PlatformUserDetailPage>
 */
#[Icon('users')]
#[Group('Платформа', 'server-stack')]
#[Order(1)]
final class PlatformUserResource extends ModelResource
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
