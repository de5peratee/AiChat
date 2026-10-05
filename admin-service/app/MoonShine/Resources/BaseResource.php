<?php

declare(strict_types=1);

namespace App\MoonShine\Resources;

use MoonShine\Laravel\Resources\ModelResource;

/**
 * База для ресурсов админки: включает проверку прав через Gate-политики
 * (App\Policies\AdminPolicy): супер-админ — полный доступ, модератор — просмотр.
 *
 * @template TModel of \Illuminate\Database\Eloquent\Model
 * @template TIndexPage of \MoonShine\Contracts\UI\PageContract
 * @template TFormPage of \MoonShine\Contracts\UI\PageContract
 * @template TDetailPage of \MoonShine\Contracts\UI\PageContract
 *
 * @extends ModelResource<TModel, TIndexPage, TFormPage, TDetailPage>
 */
abstract class BaseResource extends ModelResource
{
    protected bool $withPolicy = true;
}
