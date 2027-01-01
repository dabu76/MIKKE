<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Api\PublicApiTestCase;
use Tests\Support\TestImage;

class PlacePhotoTest extends PublicApiTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create();
        $this->admin->organizations()->attach($this->organization->id, ['role' => Organization::ROLE_OWNER]);
    }

    private function upload(string $placeId, array $overrides = [])
    {
        return $this->post("/api/v1/admin/places/{$placeId}/photos", [
            'file' => UploadedFile::fake()->createWithContent('photo.png', TestImage::png()),
            'attribution' => '조호성',
            'license' => 'own',
            ...$overrides,
        ], ['Accept' => 'application/json']);
    }

    public function test_admin_uploads_a_photo_and_it_appears_on_the_public_place(): void
    {
        $place = $this->place(['name' => '法善寺']);
        $this->assertError($this->upload($place->public_id), 401, 'unauthenticated');

        $this->actingAs($this->admin);
        $response = $this->upload($place->public_id)->assertCreated()
            ->assertJsonPath('data.attribution', '조호성')
            ->assertJsonPath('data.license_name', 'MIKKE')
            ->assertJsonPath('data.width', 300)
            ->assertJsonPath('data.height', 200);

        $media = Media::sole();
        Storage::disk('public')->assertExists($media->storage_path);
        $this->assertStringStartsWith('/storage/places/', $response->json('data.url'));
        $this->assertSame($this->organization->id, $media->organization_id);

        $this->upload($place->public_id, ['attribution' => 'Wiki User', 'license' => 'CC BY-SA 4.0', 'source_url' => 'https://commons.wikimedia.org/wiki/File:x.jpg'])
            ->assertCreated()->assertJsonPath('data.license_url', 'https://creativecommons.org/licenses/by-sa/4.0/');

        $photos = $this->getJson("/api/v1/places/{$place->public_id}")->assertOk()->json('data.photos');
        $this->assertSame(['조호성', 'Wiki User'], array_column($photos, 'attribution'));
        $this->assertCount(2, $this->getJson('/api/v1/admin/place-photos')->json('data.0.photos'));
    }

    public function test_upload_is_validated(): void
    {
        $place = $this->place();
        $this->actingAs($this->admin);

        $this->assertError($this->upload($place->public_id, ['attribution' => '']), 422, 'validation_error');
        $this->assertError($this->upload($place->public_id, ['license' => 'google']), 422, 'validation_error');
        $this->assertError($this->upload($place->public_id, ['file' => UploadedFile::fake()->createWithContent('a.png', TestImage::png(50, 50))]), 422, 'validation_error');
        $this->assertError($this->upload($place->public_id, ['file' => UploadedFile::fake()->createWithContent('a.txt', 'hello')]), 422, 'validation_error');
        $this->assertSame(0, Media::count());
    }

    public function test_deleting_a_photo_removes_the_file_when_unused(): void
    {
        $place = $this->place();
        $other = $this->place(['name' => '別の場所']);
        $this->actingAs($this->admin);
        $id = $this->upload($place->public_id)->json('data.id');
        $media = Media::findOrFail($id);

        $this->assertError($this->deleteJson("/api/v1/admin/places/{$other->public_id}/photos/{$id}"), 404, 'not_found');

        $this->deleteJson("/api/v1/admin/places/{$place->public_id}/photos/{$id}")->assertNoContent();
        Storage::disk('public')->assertMissing($media->storage_path);
        $this->assertSame(0, Media::count());
        $this->assertSame([], $this->getJson("/api/v1/places/{$place->public_id}")->json('data.photos'));
    }

    public function test_stories_without_a_cover_use_the_place_photo(): void
    {
        $place = $this->place(['name' => '難波八阪神社']);
        $content = $this->content(['title' => '獅子の口'], $place);
        $this->assertNull($this->getJson("/api/v1/contents/{$content->public_id}")->json('data.cover'));

        $this->actingAs($this->admin);
        $this->upload($place->public_id)->assertCreated();

        $cover = $this->getJson("/api/v1/contents/{$content->public_id}")->json('data.cover');
        $this->assertSame('조호성', $cover['attribution']);
        $this->assertStringStartsWith('/storage/places/', $cover['url']);
        $this->assertSame('조호성', $this->getJson('/api/v1/contents')->json('data.0.cover.attribution'));
    }
}
