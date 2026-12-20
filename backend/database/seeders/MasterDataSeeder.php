<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PlaceType;
use App\Models\Region;
use Illuminate\Database\Seeder;

/** カテゴリ・場所種別・地域。何度実行しても増えない。 */
class MasterDataSeeder extends Seeder
{
    private const CATEGORIES = [
        'history' => '歴史', 'culture' => '文化', 'food' => '食',
        'nature' => '自然', 'townscape' => '街並み・建築', 'shopping' => '買い物',
    ];

    private const PLACE_TYPES = [
        'temple' => '寺院', 'shrine' => '神社', 'shopping-street' => '商店街・通り', 'market' => '市場',
        'theater' => '劇場', 'library' => '図書館', 'department-store' => '百貨店', 'shop' => '店舗',
        'historic-building' => '歴史的建築', 'district' => 'エリア',
    ];

    private const AREAS = [
        'namba' => '難波', 'shinsaibashi' => '心斎橋', 'horie' => '堀江', 'karahori' => '空堀',
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::CATEGORIES as $slug => $name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $order += 10]);
        }

        foreach (self::PLACE_TYPES as $slug => $name) {
            PlaceType::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $prefecture = Region::firstOrCreate(['parent_id' => null, 'slug' => 'osaka'], ['name' => '大阪府']);
        $city = Region::firstOrCreate(['parent_id' => $prefecture->id, 'slug' => 'osaka-city'], ['name' => '大阪市']);

        foreach (self::AREAS as $slug => $name) {
            Region::firstOrCreate(['parent_id' => $city->id, 'slug' => $slug], ['name' => $name]);
        }
    }
}
