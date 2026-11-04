<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = new User;
        $user->name = 'Dana Member';
        $user->email = 'dana@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = 'cfim';
        $user->save();

        return $user;
    }

    /** Minimal real JPEG bytes so server-side MIME detection passes without GD. */
    private function jpegUpload(string $name = 'photo.jpg'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'phototest').'.jpg';
        file_put_contents($path, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00");

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }

    public function test_profile_photo_section_uses_the_themed_picker(): void
    {
        $this->actingAs($this->member())->get('/member/profile')->assertOk()
            ->assertSee('data-image-picker', false)
            ->assertSee('Choose image', false)
            ->assertSee('Upload photo', false)
            ->assertSee('Your roles', false)
            ->assertSee('managed by an administrator', false)
            ->assertSee('data-password-toggle', false)
            ->assertDontSee('data-editor-tabs', false)
            ->assertDontSee('type="file" name="photo" required', false);
    }

    public function test_photo_upload_and_removal_still_work(): void
    {
        Storage::fake('public');
        $member = $this->member();

        $this->actingAs($member)->post(route('member.profile.photo.update'), [
            'photo' => $this->jpegUpload(),
        ])->assertRedirect();
        $this->assertStringStartsWith('/storage/uim/profiles/', $member->refresh()->photo_path);

        $this->actingAs($member)->delete(route('member.profile.photo.destroy'))->assertRedirect();
        $this->assertNull($member->refresh()->photo_path);
    }

    public function test_invalid_profile_photo_is_rejected_without_changing_the_saved_photo(): void
    {
        $member = $this->member();
        $member->photo_path = '/storage/uim/profiles/existing.jpg';
        $member->save();

        $this->actingAs($member)->from('/member/profile')->post(route('member.profile.photo.update'), [
            'photo' => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
        ])->assertRedirect('/member/profile')->assertSessionHasErrors('photo');

        $this->assertSame('/storage/uim/profiles/existing.jpg', $member->refresh()->photo_path);
    }
}
