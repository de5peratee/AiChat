<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserResource extends JsonResource
{
    /** @param User $resource */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatar_url,
            'plan' => $this->plan,
            'age_confirmed' => $this->age_confirmed,
            'is_admin' => $this->is_admin,
            'entitlements' => app(Entitlements::class)->for($this->plan),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
