<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\CreditsLedger;

use App\Models\CreditsLedgerRecord;
use App\MoonShine\Resources\CreditsLedger\Pages\CreditsLedgerIndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * Движения кредитов (ai_db.credits_ledger): начисления/списания и баланс после.
 *
 * @extends ModelResource<CreditsLedgerRecord, CreditsLedgerIndexPage, null, null>
 */
#[Icon('banknotes')]
#[Group('Платформа', 'server-stack')]
#[Order(3)]
final class CreditsLedgerResource extends ModelResource
{
    protected string $model = CreditsLedgerRecord::class;

    protected string $column = 'reason';

    protected bool $simplePaginate = true;

    protected string $sortColumn = 'id';

    public function getTitle(): string
    {
        return 'Кредиты';
    }

    public function getUriKey(): string
    {
        return 'credits';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::UPDATE, Action::DELETE, Action::MASS_DELETE);
    }

    protected function pages(): array
    {
        return [
            CreditsLedgerIndexPage::class,
        ];
    }

    protected function search(): array
    {
        return ['id', 'reason'];
    }
}
