<?php

namespace Modules\File\Tests\Contract;

use App\Core\StorageInterface;
use App\Core\StorageResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\File\Actions\UploadFile;
use Modules\File\Models\File;
use Modules\File\Module;
use Tests\TestCase;

/**
 * Contract tests for module-file-upload (FR-FILE-001..006, FR-ERRMAP-FILE).
 */
class FileModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        // Bind a real LocalStorage so store() actually works against the faked disk
        $this->app->bind(StorageInterface::class, \App\Core\LocalStorage::class);
    }

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-file-upload', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertSame(['module-auth'], $m->dependencies());
        $this->assertContains('file.uploaded', $m->emits());
        $this->assertContains('file.deleted', $m->emits());
        $this->assertContains('files:view', $m->permissions());
        $this->assertContains('files:delete', $m->permissions());
        $this->assertFalse($m->isLogOnly());
    }

    // ------------------------------------------------------------------
    // 2. Upload success: correct shape, file persisted, event emitted
    // ------------------------------------------------------------------

    public function test_upload_returns_correct_shape_and_emits_event(): void
    {
        Event::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/files', [
            'file' => UploadedFile::fake()->image('photo.jpg'),
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['id', 'url', 'mime', 'size', 'original_name', 'meta']);

        $this->assertDatabaseHas('files', ['id' => $response->json('id')]);

        Event::assertDispatched('file.uploaded', function ($event, $payloads) use ($response) {
            $payload = $payloads[0]->payload ?? [];
            return isset($payload['file_id']) && $payload['file_id'] === $response->json('id');
        });
    }

    // ------------------------------------------------------------------
    // 3. File too large → 413 FILE_TOO_LARGE
    // ------------------------------------------------------------------

    public function test_upload_rejects_oversized_file(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Create a fake file just over 10 MB
        $oversized = UploadedFile::fake()->create('big.pdf', (UploadFile::MAX_SIZE_BYTES / 1024) + 1, 'application/pdf');

        $response = $this->postJson('/api/files', ['file' => $oversized]);

        $response->assertStatus(413);
        $response->assertJsonPath('code', 'FILE_TOO_LARGE');
    }

    // ------------------------------------------------------------------
    // 4. Invalid MIME → 415 FILE_TYPE_NOT_ALLOWED
    // ------------------------------------------------------------------

    public function test_upload_rejects_disallowed_mime(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // .exe is not in the whitelist
        $exe = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $response = $this->postJson('/api/files', ['file' => $exe]);

        $response->assertStatus(415);
        $response->assertJsonPath('code', 'FILE_TYPE_NOT_ALLOWED');
    }

    // ------------------------------------------------------------------
    // 5. Unauthenticated upload → 401
    // ------------------------------------------------------------------

    public function test_upload_requires_authentication(): void
    {
        $response = $this->postJson('/api/files', [
            'file' => UploadedFile::fake()->image('photo.jpg'),
        ]);

        $response->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 6. DELETE calls storage->delete, removes DB record, emits event
    // ------------------------------------------------------------------

    public function test_delete_removes_file_and_emits_event(): void
    {
        Event::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Upload first so we have a real record + stored file
        $uploadResponse = $this->postJson('/api/files', [
            'file' => UploadedFile::fake()->image('del.png'),
        ]);
        $uploadResponse->assertOk();
        $fileId = $uploadResponse->json('id');

        $response = $this->deleteJson("/api/files/{$fileId}");

        $response->assertOk();
        $response->assertJsonPath('status', 'deleted');
        $this->assertDatabaseMissing('files', ['id' => $fileId]);

        Event::assertDispatched('file.deleted', function ($event, $payloads) use ($fileId) {
            $payload = $payloads[0]->payload ?? [];
            return isset($payload['file_id']) && $payload['file_id'] === $fileId;
        });
    }

    // ------------------------------------------------------------------
    // 7. DELETE non-existent id → 404 RESOURCE_NOT_FOUND
    // ------------------------------------------------------------------

    public function test_delete_nonexistent_file_returns_404(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/files/99999');

        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // 8. SHA-256 hash is written to meta
    // ------------------------------------------------------------------

    public function test_upload_stores_sha256_in_meta(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/files', [
            'file' => UploadedFile::fake()->image('hash_test.jpg'),
        ]);

        $response->assertOk();
        $meta = $response->json('meta');
        $this->assertArrayHasKey('sha256', $meta);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $meta['sha256']);
    }

    // ------------------------------------------------------------------
    // 9. GET /api/files/{id} returns file shape
    // ------------------------------------------------------------------

    public function test_show_returns_file_shape(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $uploadResponse = $this->postJson('/api/files', [
            'file' => UploadedFile::fake()->image('show.jpg'),
        ]);
        $fileId = $uploadResponse->json('id');

        $response = $this->getJson("/api/files/{$fileId}");
        $response->assertOk();
        $response->assertJsonStructure(['id', 'url', 'mime', 'size', 'original_name', 'meta']);
        $response->assertJsonPath('id', $fileId);
    }

    // ------------------------------------------------------------------
    // 10. Missing file field → 422 validation error
    // ------------------------------------------------------------------

    public function test_upload_without_file_field_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/files', []);

        $response->assertStatus(422);
    }
}
