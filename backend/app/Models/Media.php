<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'organization_id', 'uploaded_by_user_id', 'storage_disk', 'storage_path', 'mime_type', 'size_bytes',
    'width', 'height', 'alt_text', 'license_name', 'license_url', 'attribution_text', 'source_url', 'remote_url',
])]
class Media extends Model
{
    public const UPDATED_AT = null;

    /** ファイルを置かず、元の URL を表示する写真。 */
    public const REMOTE_DISK = 'remote';

    protected $table = 'media';

    public function isRemote(): bool
    {
        return $this->storage_disk === self::REMOTE_DISK;
    }

    /** 画面に出す画像の URL。 */
    public function publicUrl(): string
    {
        return $this->isRemote() ? (string) $this->remote_url : Storage::disk($this->storage_disk)->url($this->storage_path);
    }
}
