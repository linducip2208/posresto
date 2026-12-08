<?php

namespace Tests\Feature;

use App\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Upload tidak boleh percaya ekstensi dari nama file client.
 * Ekstensi disimpan selalu berasal dari MIME terverifikasi.
 */
class MediaSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_stored_extension_comes_from_verified_mime(): void
    {
        Storage::fake('public');

        // File ber-isi JPEG valid tapi bernama shell.php (spoofing ekstensi).
        $jpeg = UploadedFile::fake()->image('foto.jpg', 100, 100);
        $file = new UploadedFile($jpeg->getRealPath(), 'shell.php', 'image/jpeg', null, true);

        $media = MediaService::store($file, 'test');

        $this->assertStringEndsWith('.jpg', $media->path);
        $this->assertStringNotContainsString('.php', $media->path);
        $this->assertSame('image/jpeg', $media->mime);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_disallowed_mime_is_rejected(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        MediaService::store($file, 'test');
    }

    public function test_oversize_file_is_rejected(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('besar.pdf', (MediaService::MAX_SIZE_KB + 1) * 1024, 'application/pdf');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        MediaService::store($file, 'test');
    }
}
