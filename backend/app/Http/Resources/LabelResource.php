<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** slug と名称だけを持つ参照（カテゴリ・地域・場所種別）。 */
class LabelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['slug' => $this->slug, 'name' => $this->name];
    }
}
