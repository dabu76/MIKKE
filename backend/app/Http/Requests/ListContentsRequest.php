<?php

namespace App\Http\Requests;

class ListContentsRequest extends PublicListRequest
{
    protected function cursorColumns(): array
    {
        return ['last_published_at' => 'datetime', 'public_id' => 'uuid'];
    }
}
