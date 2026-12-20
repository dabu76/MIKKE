<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

/** 運営が決めた順で返すため、受け付けるのは limit と cursor だけ。 */
class ListCollectionContentsRequest extends PublicListRequest
{
    protected function cursorColumns(): array
    {
        return ['collection_contents.sort_order' => 'integer', 'public_id' => 'uuid'];
    }

    public function rules(): array
    {
        return Arr::only(parent::rules(), ['limit', 'cursor']);
    }
}
