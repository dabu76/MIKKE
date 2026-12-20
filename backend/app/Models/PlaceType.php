<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** 場所種別（寺院・市場など）。 */
#[Fillable(['slug', 'name'])]
class PlaceType extends Model
{
    /** updated_at 列を持たない。 */
    public const UPDATED_AT = null;
}
