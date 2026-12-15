<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_upload_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Yusuf Pratama']);

        $file = UploadedFile::fake()->image('ekspresi.jpg', 300, 300);

        $response = $this->actingAs($user)
            ->post(route('account.avatar.update'), [
                'avatar' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);

        $this->actingAs($user)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee($user->avatarUrl(), false);
    }

    public function test_replacing_profile_photo_deletes_old_photo(): void
    {
        Storage::fake('public');
        $oldFile = UploadedFile::fake()->image('lama.png', 200, 200);
        $oldPath = $oldFile->store('avatars', 'public');

        $user = User::factory()->create(['avatar' => $oldPath]);
        $newFile = UploadedFile::fake()->image('baru.webp', 200, 200);

        $response = $this->actingAs($user)
            ->post(route('account.avatar.update'), [
                'avatar' => $newFile,
            ]);

        $response->assertRedirect();
        $user->refresh();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($user->avatar);
        $this->assertNotEquals($oldPath, $user->avatar);
    }

    public function test_invalid_file_type_fails_avatar_validation(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $response = $this->actingAs($user)
            ->post(route('account.avatar.update'), [
                'avatar' => $invalidFile,
            ]);

        $response->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar);
    }

    public function test_authenticated_user_can_delete_profile_photo(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('foto.jpg', 200, 200);
        $path = $file->store('avatars', 'public');

        $user = User::factory()->create([
            'name' => 'Yusuf',
            'avatar' => $path,
        ]);

        $response = $this->actingAs($user)
            ->delete(route('account.avatar.destroy'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->avatar);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_guest_cannot_upload_or_delete_profile_photo(): void
    {
        $this->post(route('account.avatar.update'))
            ->assertRedirect(route('login'));

        $this->delete(route('account.avatar.destroy'))
            ->assertRedirect(route('login'));
    }
}
