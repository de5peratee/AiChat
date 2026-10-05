<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class WorldLoreEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'world_id' => $this->world_id,
            'title' => $this->title,
            'content' => $this->content,
            'keywords' => $this->keywords,
            'enabled' => $this->enabled,
            'always_on' => $this->always_on,
            'probability' => $this->probability,
            'sort_order' => $this->sort_order,
            'priority' => $this->priority,
            'group_label' => $this->group_label,
        ];
    }
}
