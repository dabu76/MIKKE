<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Place;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** 写真ファイルを保存し、media と場所への結び付けを作る。 */
class MediaStore
{
    public const DISK = 'public';

    /** ライセンスの表示名とリンク。 */
    private const LICENSE_URLS = [
        'CC BY 4.0' => 'https://creativecommons.org/licenses/by/4.0/',
        'CC BY-SA 4.0' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'CC0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
    ];

    /**
     * @param  array{organization_id: int, uploaded_by_user_id?: int|null, attribution: string, license_name: string|null, license_url?: string|null, source_url?: string|null, remote_url?: string|null, alt?: string|null}  $meta
     */
    public function store(string $contents, string $extension, array $meta, string $folder = 'places'): Media
    {
        $size = @getimagesizefromstring($contents);
        if ($size === false) {
            throw new \InvalidArgumentException('Not an image.');
        }

        $path = $folder.'/'.Str::uuid()->toString().'.'.$extension;
        Storage::disk(self::DISK)->put($path, $contents);

        return Media::create([
            'organization_id' => $meta['organization_id'],
            'uploaded_by_user_id' => $meta['uploaded_by_user_id'] ?? null,
            'storage_disk' => self::DISK,
            'storage_path' => $path,
            'mime_type' => $size['mime'],
            'size_bytes' => strlen($contents),
            'width' => $size[0] ?: null,
            'height' => $size[1] ?: null,
            'alt_text' => $meta['alt'] ?? null,
            'license_name' => $meta['license_name'],
            'license_url' => $meta['license_url'] ?? (self::LICENSE_URLS[$meta['license_name']] ?? null),
            'attribution_text' => mb_substr($meta['attribution'], 0, 500),
            'source_url' => $meta['source_url'] ?? null,
            'remote_url' => $meta['remote_url'] ?? null,
        ]);
    }

    /**
     * ファイルを置かず、元の画像 URL だけで写真を登録する（本番用）。同じ URL があればそれを返す。
     *
     * @param  array{organization_id: int, attribution: string, license_name: string|null, license_url?: string|null, source_url?: string|null, alt?: string|null, mime_type?: string|null, width?: int|null, height?: int|null}  $meta
     */
    public function storeRemote(string $url, array $meta): Media
    {
        $path = 'remote/'.sha1($url);
        $existing = Media::where('storage_disk', Media::REMOTE_DISK)->where('storage_path', $path)->first();
        if ($existing !== null) {
            return $existing;
        }

        return Media::create([
            'organization_id' => $meta['organization_id'],
            'storage_disk' => Media::REMOTE_DISK,
            'storage_path' => $path,
            'mime_type' => $meta['mime_type'] ?? 'image/jpeg',
            'size_bytes' => 0,
            'width' => $meta['width'] ?? null,
            'height' => $meta['height'] ?? null,
            'alt_text' => $meta['alt'] ?? null,
            'license_name' => $meta['license_name'],
            'license_url' => $meta['license_url'] ?? (self::LICENSE_URLS[$meta['license_name']] ?? null),
            'attribution_text' => mb_substr($meta['attribution'], 0, 500),
            'source_url' => $meta['source_url'] ?? null,
            'remote_url' => $url,
        ]);
    }

    public function attach(Place $place, Media $media): void
    {
        if ($place->media()->whereKey($media->id)->exists()) {
            return;
        }
        $next = (int) DB::table('place_media')->where('place_id', $place->id)->max('sort_order') + 1;
        $place->media()->attach($media->id, ['sort_order' => $next]);
    }

    /** 場所から外し、どこにも使われていなければファイルごと消す。 */
    public function detach(Place $place, Media $media): void
    {
        $place->media()->detach($media->id);

        $used = DB::table('place_media')->where('media_id', $media->id)->exists()
            || DB::table('content_media')->where('media_id', $media->id)->exists()
            || DB::table('content_sections')->where('media_id', $media->id)->exists()
            || DB::table('candidate_photos')->where('media_id', $media->id)->exists();

        if (! $used) {
            if (! $media->isRemote()) {
                Storage::disk($media->storage_disk)->delete($media->storage_path);
            }
            $media->delete();
        }
    }
}
