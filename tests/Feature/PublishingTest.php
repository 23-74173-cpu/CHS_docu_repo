<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use App\Models\User;
use App\Services\UimContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = new User;
        $user->name = 'Ari Admin';
        $user->email = 'ari@g.batstate-u.edu.ph';
        $user->password = 'admin-pass-1';
        $user->role = User::ROLE_ADMIN;
        $user->save();

        return $user;
    }

    public function test_draft_changes_stay_off_the_public_page_until_publish(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put('/admin/content', [
            'council' => [
                'shortName' => 'CHS SC · UIM',
                'welcome' => 'Welcome line',
                'title' => 'Unpublished Draft Title XYZ',
                'tagline' => 'Ne Quis Post Tergum',
                'email' => 'conahssc.nasugbu@g.batstate-u.edu.ph',
                'address' => 'BatStateU, Nasugbu',
            ],
            'leaders' => [['role' => 'Adviser', 'name' => 'Adviser Name']],
            'footer' => ['note' => 'Note'],
            'navigation' => [['label' => 'Committees', 'href' => '#committees']],
        ])->assertRedirect();

        // Live page still shows the fallback title, not the draft.
        $this->get('/')->assertOk()->assertDontSee('Unpublished Draft Title XYZ');

        $this->post('/admin/publish')->assertRedirect();

        $this->get('/')->assertOk()->assertSee('Unpublished Draft Title XYZ');

        $row = SiteContent::where('key', UimContent::KEY_COUNCIL)->first();
        $this->assertEquals($admin->id, $row->published_by);
        $this->assertNotNull($row->published_at);
    }

    public function test_member_cannot_publish_or_edit_content(): void
    {
        $member = new User;
        $member->name = 'Dana Member';
        $member->email = 'dana@g.batstate-u.edu.ph';
        $member->password = 'member-pass-1';
        $member->role = User::ROLE_MEMBER;
        $member->save();

        $this->actingAs($member);
        $this->get('/admin/content')->assertForbidden();
        $this->post('/admin/publish')->assertForbidden();
    }

    public function test_public_payload_never_contains_member_emails(): void
    {
        $payload = UimContent::publishedPayload();

        // The council's own contact address is intentionally public.
        $this->assertSame(
            'conahssc.nasugbu@g.batstate-u.edu.ph',
            $payload['council']['email']
        );

        // No roster (head/member) address may leak into the public payload.
        $roster = json_encode($payload['committees']);
        $this->assertStringNotContainsString('@', $roster);

        // Defense in depth: even a stored email would be stripped.
        $dirty = UimContent::defaultCommittees();
        $dirty[0]['members'][0]['email'] = 'private@g.batstate-u.edu.ph';
        $clean = UimContent::stripEmails($dirty);
        $this->assertStringNotContainsString('private@g.batstate-u.edu.ph', json_encode($clean));
    }

    public function test_image_upload_validates_type_and_slot(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required for generated image fixtures.');
        }

        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin);

        // Seed a draft so the slot resolves.
        UimContent::saveDraft(UimContent::KEY_COUNCIL, UimContent::defaultFor(UimContent::KEY_COUNCIL), $admin);

        $this->post('/admin/images', [
            'slot' => 'hero',
            'image' => UploadedFile::fake()->image('hero.png', 1200, 600),
        ])->assertRedirect();
        $this->assertStringStartsWith(
            '/storage/'.UimContent::IMAGE_DIR.'/',
            UimContent::draftOf(UimContent::KEY_COUNCIL)['heroBackground']
        );

        $this->post('/admin/images', [
            'slot' => 'hero',
            'image' => UploadedFile::fake()->create('evil.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('image');

        $this->post('/admin/images', [
            'slot' => 'nope',
            'image' => UploadedFile::fake()->image('x.png'),
        ])->assertStatus(422);
    }

    public function test_member_sees_only_their_committee(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);
        UimContent::publishAll($admin);

        $member = new User;
        $member->name = 'Dana Member';
        $member->email = 'dana@g.batstate-u.edu.ph';
        $member->password = 'member-pass-1';
        $member->role = User::ROLE_MEMBER;
        $member->committee_key = 'cfim';
        $member->save();

        $this->actingAs($member)
            ->get('/member/dashboard')
            ->assertOk()
            ->assertSee('Committee on Financial Integrity and Management')
            ->assertDontSee('Committee on Honing and Enhancing Artistry');
    }

    public function test_reordering_committee_members_preserves_their_portraits(): void
    {
        $admin = $this->admin();
        $committee = UimContent::defaultCommittees()[0];
        $committee['members'] = [
            ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Member A', 'position' => 'Officer', 'rank' => 1, 'photo' => '/storage/uim/member-a.webp'],
            ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Member B', 'position' => 'Member', 'rank' => 5, 'photo' => '/storage/uim/member-b.webp'],
        ];
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, [$committee], $admin);

        $this->actingAs($admin)
            ->put('/admin/committees/cfim', [
                'abbr' => 'CFIM',
                'name' => $committee['name'],
                'blurb' => $committee['blurb'],
                'form' => 'funds',
                'head' => $committee['head'],
                'members' => [
                    ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Member B', 'position' => 'Member', 'rank' => 1],
                    ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Member A', 'position' => 'Officer', 'rank' => 5],
                ],
            ])
            ->assertRedirect();

        $members = UimContent::draftOf(UimContent::KEY_COMMITTEES)[0]['members'];
        $this->assertSame('/storage/uim/member-b.webp', $members[0]['photo']);
        $this->assertSame('/storage/uim/member-a.webp', $members[1]['photo']);
    }
}
