<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'organization_id', 'uploaded_by_user_id', 'storage_disk', 'storage_path', 'mime_type', 'size_bytes',
    'width', 'height', 'alt_text', 'license_name', 'license_url', 'attribution_text', 'source_url',
])]
class Media extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'media';
}
