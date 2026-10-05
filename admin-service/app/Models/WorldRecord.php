<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Read-only проекция worlds из world_db: имена миров в связях админки. */
final class WorldRecord extends Model
{
    protected $connection = 'world_db';

    protected $table = 'worlds';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['system_prompt', 'rules', 'description', 'prompt_template_id'];

    protected function casts(): array
    {
        return [
            'nsfw' => 'boolean',
            'is_featured' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<PlatformUser, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'owner_id');
    }
}
