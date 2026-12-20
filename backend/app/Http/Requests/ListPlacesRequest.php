<?php

namespace App\Http\Requests;

class ListPlacesRequest extends PublicListRequest
{
    protected function cursorColumns(): array
    {
        return ['created_at' => 'datetime', 'public_id' => 'uuid'];
    }
}
