<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['parent_id', 'name', 'slug'])]
class Region extends Model
{
    /** @return BelongsTo<Region, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Region, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<Place, $this> */
    public function places(): HasMany
    {
        return $this->hasMany(Place::class);
    }

    /**
     * slugに一致する地域と、その配下すべてのID。
     * slugは親地域内でのみ一意なので、同じslugの地域が複数あればすべて対象になる。
     *
     * @return list<int>
     */
    public static function idsWithDescendants(string $slug): array
    {
        $rows = DB::select(<<<'SQL'
            WITH RECURSIVE tree AS (
                SELECT id FROM regions WHERE slug = ?
                UNION
                SELECT r.id FROM regions r JOIN tree t ON r.parent_id = t.id
            )
            SELECT id FROM tree
            SQL, [$slug]);

        return array_map(fn (object $row): int => (int) $row->id, $rows);
    }
}
