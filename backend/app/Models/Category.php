<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** コンテンツの分類（歴史・文化・食など）。 */
#[Fillable(['slug', 'name', 'sort_order'])]
class Category extends Model
{
    /** updated_at 列を持たない。 */
    public const UPDATED_AT = null;
}
