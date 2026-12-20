<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** 出典。URLのほか書籍・インタビューも扱う。 */
#[Fillable(['organization_id', 'source_type', 'title', 'url', 'citation'])]
class ContentSource extends Model
{
    /** updated_at 列を持たない。 */
    public const UPDATED_AT = null;
}
