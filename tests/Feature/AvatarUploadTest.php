<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_php_file_renamed_to_jpg_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $upload = $this->phpFileNamed('shell.jpg');

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->post(route('profile.avatar.update'), ['avatar' => $upload])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasErrors([
                'avatar' => 'The avatar field must be an image.',
            ]);

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertFileDoesNotExist(public_path('uploads/shell.jpg'));
    }

    public function test_a_jpeg_with_appended_php_is_reencoded_without_the_payload(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $upload = $this->jpegWithAppendedPhp();

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $upload])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Profile picture updated.');

        $path = $user->fresh()->avatar_path;

        $this->assertMatchesRegularExpression('/\Aavatars\/[0-9a-f-]{36}\.webp\z/', (string) $path);

        $stored = Storage::disk('local')->get($path);

        $this->assertStringStartsWith('RIFF', $stored);
        $this->assertStringContainsString('WEBP', $stored);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertStringNotContainsString('owned', $stored);
        $this->assertFileDoesNotExist(public_path('uploads/avatar.jpg'));

        $this->actingAs($user)
            ->get(route('profile.avatar.show'))
            ->assertOk()
            ->assertHeader('content-type', 'image/webp')
            ->assertHeader('x-content-type-options', 'nosniff')
            ->assertHeader('content-security-policy', "default-src 'none'");

        @unlink($upload->getRealPath());
    }

    public function test_another_user_cannot_read_the_stored_avatar(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('profile.avatar.update'), ['avatar' => $this->jpegWithAppendedPhp()])
            ->assertRedirect(route('profile.show'));

        $this->actingAs($other)
            ->get(route('profile.avatar.show'))
            ->assertNotFound();

        $this->assertNotNull($owner->fresh()->avatar_path);
    }

    public function test_avatar_uploads_return_429_after_five_per_minute(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)
                ->post(route('profile.avatar.update'), [
                    'avatar' => $this->phpFileNamed('shell.jpg'),
                ])
                ->assertRedirect();
        }

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), [
                'avatar' => $this->phpFileNamed('shell.jpg'),
            ])
            ->assertTooManyRequests();

        $this->assertNull($user->fresh()->avatar_path);
    }

    /**
     * A real upload, not UploadedFile::fake(). The fake reports a MIME type taken
     * from the filename, so a .jpg name would skip the content check.
     */
    private function phpFileNamed(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents($path, "<?php echo 'owned';");

        return new UploadedFile($path, $name, null, null, true);
    }

    private function jpegWithAppendedPhp(): UploadedFile
    {
        $image = imagecreatetruecolor(64, 64);
        imagefilledrectangle($image, 0, 0, 63, 63, imagecolorallocate($image, 12, 80, 160));
        ob_start();
        imagejpeg($image);
        imagedestroy($image);

        $path = tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents($path, ob_get_clean()."\n<?php echo 'owned';");

        return new UploadedFile($path, 'avatar.jpg', 'image/jpeg', null, true);
    }
}
