<?php

namespace App\Models;

use App\Casts\AsPreciseDateTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['source', 'status', 'fetched_count', 'new_count', 'changed_count', 'removed_count', 'error', 'started_at', 'finished_at'])]
class ImportRun extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['started_at' => AsPreciseDateTime::class, 'finished_at' => AsPreciseDateTime::class];
    }
}
