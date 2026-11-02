<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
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

    public function test_published_leadership_content_reaches_the_public_landing_page(): void
    {
        $admin = $this->admin();
        $leaders = [
            ['role' => 'Adviser', 'name' => 'Published Adviser Profile', 'photo' => '/assets/people/balboa.webp'],
            ['role' => 'President', 'name' => 'Published President Profile', 'photo' => '/assets/people/pepino.webp'],
            ['role' => 'VP Internal Affairs', 'name' => 'Published Internal Profile', 'photo' => '/assets/people/villacrusis.webp'],
            ['role' => 'VP External Affairs', 'name' => 'Published External Profile', 'photo' => '/assets/people/falces.webp'],
        ];

        UimContent::saveDraft(UimContent::KEY_LEADERS, $leaders, $admin);

        $this->get('/')->assertOk()->assertDontSee('Published Adviser Profile');

        UimContent::publishAll($admin);

        $this->get('/')->assertOk()
            ->assertSee('Published Adviser Profile')
            ->assertSee('Published President Profile')
            ->assertSee('Published Internal Profile')
            ->assertSee('Published External Profile');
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

    public function test_committee_edit_renders_member_card_grid(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);

        $response = $this->actingAs($admin)->get('/admin/committees/cfim')->assertOk();
        $content = $response->getContent();

        // One card per member, keyed by stable member id (not array position).
        // The add-member <template> holds one inert card: exclude it.
        $rendered = preg_replace('/<template.*?<\/template>/s', '', $content);
        $this->assertSame(6, substr_count($rendered, 'data-member-card="member"'));
        $this->assertSame(1, substr_count($rendered, 'data-member-card="head"'));
        // No per-member tabstrip remains; the head lives in the Members panel.
        $this->assertSame(0, substr_count($rendered, 'data-member-tab="'));
        $this->assertSame(0, substr_count($rendered, 'data-member-panel="'));
        $response->assertSee('Move up', false)
            ->assertSee('Move down', false)
            ->assertSee('data-member-drag-handle', false)
            ->assertSee('data-member-order-live', false)
            ->assertDontSee('>Display Order</label>', false)
            ->assertDontSee('Duplicate Display Order', false)
            ->assertDontSee('data-rank-warning', false)
            ->assertDontSee('>Rank<', false)
            ->assertDontSee('Executive officer</h2>', false)
            ->assertSee('data-member-grid', false)
            ->assertSee('data-image-picker', false)
            ->assertSee('member:cfim:', false)
            ->assertSee('Display order changes directory position only', false);
    }

    public function test_content_page_groups_logos_and_branding(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);

        $this->actingAs($admin)->get('/admin/content')->assertOk()
            ->assertSee('Logos &amp; branding', false)
            ->assertSee('data-nav-target-select', false)
            ->assertSee('Custom URL', false)
            ->assertSee('aria-label="Remove link"', false)
            ->assertDontSee('type="text" name="navigation[0][href]"', false)
            ->assertSee('Identity', false)
            ->assertSee('Welcome line', false)
            ->assertDontSee('hero eyebrow', false)
            ->assertSee('Photos save to the draft immediately. Text changes save when you press Save draft.', false)
            ->assertSee('branding-logo-council', false)
            ->assertSee('Edit on committee page', false)
            ->assertDontSee('value="logo:cfim"', false)
            ->assertDontSee('branding-logo-cfim', false)
            ->assertDontSee('Hero carousel', false)
            ->assertSee('leader-grid-4', false)
            ->assertDontSee('data-member-tab="leader-0"', false)
            ->assertDontSee('branding-hero', false);
    }

    public function test_committee_directory_renders_a_responsive_table(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);

        $this->actingAs($admin)->get('/admin/committees')->assertOk()
            ->assertSee('Public directory entries and request forms shown on the public site.', false)
            ->assertSee('committee-table', false)
            ->assertSeeInOrder(['Logo', 'Abbreviation', 'Full name', 'Status', 'People', 'Request form', 'Action'])
            ->assertSee('Edit', false)
            ->assertSee('Committee on Financial Integrity and Management', false)
            ->assertDontSee('committee-grid', false)
            ->assertSee('committee-row', false);
    }

    public function test_committee_editor_uses_section_tabs_and_sticky_savebar(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);

        $response = $this->actingAs($admin)->get('/admin/committees/cfim')->assertOk();
        $response->assertSee('data-editor-tabs', false)
            ->assertSee('data-editor-tab="overview"', false)
            ->assertSee('data-editor-tab="members"', false)
            ->assertDontSee('data-editor-tab="branding"', false)
            ->assertSeeInOrder(['data-editor-panel="overview"', 'id="branding-logo-cfim"', 'data-editor-panel="members"'])
            ->assertSee('value="logo:cfim"', false)
            ->assertSee('data-track-dirty', false)
            ->assertSee('data-unsaved-indicator', false)
            ->assertSee('data-discard-guard', false)
            ->assertSee('editor-savebar', false)
            ->assertSee('id="add-member"', false)
            ->assertDontSee('<table', false)
            ->assertSeeInOrder(['Full name', 'Abbreviation', 'One-line description', 'Request form', 'Public request form link (Google Forms)', 'Display order'])
            ->assertSee('Saved as draft. Publish from Site content.', false)
            ->assertSee('Photos save to the draft immediately. Text changes save when you press Save draft.', false);
    }

    public function test_preview_renders_the_logo_carousel(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/preview')->assertOk()
            ->assertSee('data-logo-carousel', false)
            ->assertSee('CSDG', false);
    }

    public function test_portrait_upload_for_unsaved_member_returns_a_validation_error(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required for generated image fixtures.');
        }

        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);

        $this->actingAs($admin)->post('/admin/images', [
            'slot' => 'member:cfim:0123456789abcdef',
            'image' => UploadedFile::fake()->image('portrait.png', 600, 800),
        ])->assertRedirect()
            ->assertSessionHasErrors('image');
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
        $this->assertSame(['Member B', 'Member A'], array_column($members, 'name'));
        $this->assertSame([1, 2], array_column($members, 'rank'));

        $this->actingAs($admin)->get('/admin/committees/cfim')->assertOk()
            ->assertSeeInOrder(['Member B', 'Member A']);
    }

    public function test_legacy_duplicate_member_ranks_normalize_by_rank_then_submitted_position(): void
    {
        $admin = $this->admin();
        $committee = UimContent::defaultCommittees()[0];
        $committee['members'] = [
            ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'First tie', 'position' => 'Member', 'rank' => 1, 'photo' => '/storage/uim/a.webp'],
            ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Second tie', 'position' => 'Member', 'rank' => 1, 'photo' => '/storage/uim/b.webp'],
            ['member_id' => 'cccccccccccccccc', 'name' => 'Last rank', 'position' => 'Member', 'rank' => 5, 'photo' => '/storage/uim/c.webp'],
        ];
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, [$committee], $admin);

        $this->actingAs($admin)->put('/admin/committees/cfim', [
            'abbr' => 'CFIM',
            'name' => $committee['name'],
            'blurb' => $committee['blurb'],
            'form' => 'funds',
            'head' => $committee['head'],
            'members' => [
                ['member_id' => 'cccccccccccccccc', 'name' => 'Last rank', 'position' => 'Member', 'rank' => 5],
                ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'First tie', 'position' => 'Member', 'rank' => 1],
                ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Second tie', 'position' => 'Member', 'rank' => 1],
            ],
        ])->assertRedirect();

        $members = UimContent::draftOf(UimContent::KEY_COMMITTEES)[0]['members'];
        $this->assertSame(['First tie', 'Second tie', 'Last rank'], array_column($members, 'name'));
        $this->assertSame([1, 2, 3], array_column($members, 'rank'));
    }

    public function test_removing_then_adding_member_preserves_photos_for_stable_member_ids(): void
    {
        $admin = $this->admin();
        $committee = UimContent::defaultCommittees()[0];
        $committee['members'] = [
            ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Remove me', 'position' => 'Member', 'rank' => 1, 'photo' => '/storage/uim/remove.webp'],
            ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Keep me', 'position' => 'Member', 'rank' => 2, 'photo' => '/storage/uim/keep.webp'],
        ];
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, [$committee], $admin);

        $this->actingAs($admin)->put('/admin/committees/cfim', [
            'abbr' => 'CFIM',
            'name' => $committee['name'],
            'blurb' => $committee['blurb'],
            'form' => 'funds',
            'head' => $committee['head'],
            'members' => [
                ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Keep me', 'position' => 'Member', 'rank' => 1],
                ['member_id' => 'dddddddddddddddd', 'name' => 'New member', 'position' => 'Member', 'rank' => 2],
            ],
        ])->assertRedirect();

        $members = UimContent::draftOf(UimContent::KEY_COMMITTEES)[0]['members'];
        $this->assertSame(['bbbbbbbbbbbbbbbb', 'dddddddddddddddd'], array_column($members, 'member_id'));
        $this->assertSame(['/storage/uim/keep.webp', ''], array_column($members, 'photo'));
        $this->assertSame([1, 2], array_column($members, 'rank'));
    }

    public function test_validation_retry_keeps_reordered_member_photos_with_stable_ids(): void
    {
        $admin = $this->admin();
        $committee = UimContent::defaultCommittees()[0];
        $committee['members'] = [
            ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Member A', 'position' => 'Member', 'rank' => 1, 'photo' => '/storage/uim/member-a.webp'],
            ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Member B', 'position' => 'Member', 'rank' => 2, 'photo' => '/storage/uim/member-b.webp'],
        ];
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, [$committee], $admin);

        $this->actingAs($admin)->from('/admin/committees/cfim')->put('/admin/committees/cfim', [
            'abbr' => 'CFIM',
            'name' => '',
            'blurb' => $committee['blurb'],
            'display_order' => $committee['display_order'],
            'form' => 'funds',
            'google_form_url' => $committee['google_form_url'],
            'head' => $committee['head'],
            'members' => [
                ['member_id' => 'bbbbbbbbbbbbbbbb', 'name' => 'Member B', 'position' => 'Member', 'rank' => 1],
                ['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Member A', 'position' => 'Member', 'rank' => 2],
            ],
        ])->assertRedirect('/admin/committees/cfim')->assertSessionHasErrors('name');

        $response = $this->get('/admin/committees/cfim')->assertOk();
        $response->assertSeeInOrder(['data-member-id="bbbbbbbbbbbbbbbb"', 'src="/storage/uim/member-b.webp"', 'data-member-id="aaaaaaaaaaaaaaaa"', 'src="/storage/uim/member-a.webp"']);
    }

    public function test_member_ranks_do_not_change_user_roles_assignments_or_workflow_authorities(): void
    {
        $admin = $this->admin();
        $member = User::create([
            'name' => 'Workflow Reviewer',
            'email' => 'workflow-reviewer@example.test',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
        ]);
        $assignment = $member->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Project Head', 'active' => true]);
        $authority = CommitteeWorkflowAuthority::create(['user_id' => $member->id, 'committee_key' => 'cfim', 'stage' => 'review', 'active' => true]);
        $committee = UimContent::defaultCommittees()[0];
        $committee['members'] = [['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Directory member', 'position' => 'Member', 'rank' => 8, 'photo' => '']];
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, [$committee], $admin);

        $this->actingAs($admin)->put('/admin/committees/cfim', [
            'abbr' => 'CFIM',
            'name' => $committee['name'],
            'blurb' => $committee['blurb'],
            'form' => 'funds',
            'head' => $committee['head'],
            'members' => [['member_id' => 'aaaaaaaaaaaaaaaa', 'name' => 'Directory member', 'position' => 'Member', 'rank' => 1]],
        ])->assertRedirect();

        $member->refresh();
        $this->assertSame(User::ROLE_MEMBER, $member->role);
        $this->assertSame($assignment->id, $member->activeCommitteeAssignments()->sole()->id);
        $this->assertDatabaseHas('committee_workflow_authorities', ['id' => $authority->id, 'user_id' => $member->id, 'active' => true]);
    }

    public function test_navigation_rows_save_in_submitted_visual_order(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put('/admin/content', [
            'council' => UimContent::defaultFor(UimContent::KEY_COUNCIL),
            'leaders' => UimContent::defaultFor(UimContent::KEY_LEADERS),
            'footer' => UimContent::defaultFor(UimContent::KEY_FOOTER),
            'navigation' => [
                ['label' => 'Contact', 'href' => '#contact'],
                ['label' => 'Leadership', 'href' => '#leadership'],
                ['label' => 'Committees', 'href' => '#committees'],
            ],
        ])->assertRedirect();

        $navigation = UimContent::draftOf(UimContent::KEY_NAVIGATION);
        $this->assertSame(['Contact', 'Leadership', 'Committees'], array_column($navigation, 'label'));
        $this->assertSame(['#contact', '#leadership', '#committees'], array_column($navigation, 'href'));
    }

    public function test_uim_content_contains_ten_unique_committees_with_verified_and_demo_operational_keys(): void
    {
        $committees = UimContent::defaultCommittees();

        $this->assertCount(10, $committees);
        $this->assertCount(10, collect($committees)->pluck('id')->unique());
        $known = UimContent::knownCommitteeIds();
        $this->assertCount(10, $known);
        $this->assertSame(['cfim', 'chear', 'cads'], array_slice($known, 0, 3));
        $this->assertContains('demo-cams', $known);
        $this->assertFalse(UimContent::isKnownCommitteeKey('directory-01'));
        $this->assertTrue(collect($committees)->firstWhere('id', 'directory-01')['directory_only']);
        foreach ($committees as $committee) {
            $this->assertNotEmpty($committee['logo'] ?? null, "committee {$committee['id']} must display its official logo");
            $this->assertFileExists(public_path(ltrim($committee['logo'], '/')), "missing committee logo {$committee['logo']}");
        }
    }

    public function test_directory_only_committee_can_save_without_head_or_members(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultCommittees(), $admin);

        $this->actingAs($admin)
            ->put('/admin/committees/directory-01', [
                'abbr' => 'Student Life',
                'name' => 'Student Life Committee',
                'display_order' => 4,
                'blurb' => '',
                'head' => [],
                'members' => [],
            ])
            ->assertRedirect(route('admin.committees'));

        $committee = collect(UimContent::draftOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'directory-01');
        $this->assertSame('Student Life', $committee['abbr']);
        $this->assertNull($committee['head']);
        $this->assertSame([], $committee['members']);
        $this->assertNull($committee['form']);
    }

    public function test_landing_page_places_leadership_before_operational_panels_and_directory_control(): void
    {
        config(['landing.show_directory' => true]);
        $response = $this->get('/')->assertOk();
        $content = $response->getContent();

        $this->assertLessThan(strpos($content, 'id="committees"'), strpos($content, 'id="leadership"'));
        $this->assertStringContainsString('Discover other committees', $content);
        $this->assertStringContainsString('id="directoryToggle"', $content);
        $this->assertStringContainsString('id="directoryPanel"', $content);
        $directoryCommittees = collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))
            ->filter(fn (array $committee): bool => ($committee['directory_only'] ?? false) === true);
        $this->assertCount(7, $directoryCommittees);
        foreach ($directoryCommittees as $committee) {
            $this->assertStringContainsString($committee['id'], $content);
        }
        $this->assertStringNotContainsString('gsap', strtolower($content));
        $this->assertStringNotContainsString('ScrollTrigger', $content);
    }

    public function test_directory_visibility_is_reversible_without_removing_directory_data(): void
    {
        config(['landing.show_directory' => false]);

        $this->get('/')->assertOk()
            ->assertDontSee('id="directoryToggle"', false)
            ->assertDontSee('class="directory-drawer"', false);

        config(['landing.show_directory' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Discover other committees', false)
            ->assertSee('id="directoryToggle"', false);
    }

    public function test_content_page_renders_one_visible_panel_and_no_nested_forms(): void
    {
        $admin = $this->admin();
        UimContent::saveDraft(UimContent::KEY_COUNCIL, UimContent::defaultFor(UimContent::KEY_COUNCIL), $admin);
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, UimContent::defaultFor(UimContent::KEY_COMMITTEES), $admin);

        $content = $this->actingAs($admin)->get('/admin/content')->assertOk()->getContent();

        $dom = new \DOMDocument;
        @$dom->loadHTML($content);
        $xpath = new \DOMXPath($dom);

        // Exactly one panel visible server-side: no flash of all sections.
        $panels = $xpath->query('//section[@data-editor-panel]');
        $expectedTabs = ['hero', 'nav', 'leadership', 'branding', 'review'];
        $this->assertSame(count($expectedTabs), $panels->length);
        $this->assertSame($expectedTabs, array_map(fn ($panel) => $panel->getAttribute('data-editor-panel'), iterator_to_array($panels)));
        $visible = [];
        foreach ($panels as $panel) {
            /** @var \DOMElement $panel */
            if (! $panel->hasAttribute('hidden')) {
                $visible[] = $panel->getAttribute('data-editor-panel');
            }
        }
        $this->assertSame(['hero'], $visible);

        // One shared form; image upload/remove forms must not nest inside it.
        $mainForms = $xpath->query('//form[@id="cms-form"]');
        $this->assertSame(1, $mainForms->length);
        $this->assertSame(0, $xpath->query('//form[@id="cms-form"]//form')->length);
        $this->assertGreaterThan(0, $xpath->query('//form[starts-with(@id, "branding-logo-")]')->length);

        // Tabs carry the ARIA wiring and dirty-dot markers.
        foreach ($expectedTabs as $tab) {
            $controls = $xpath->query('//*[@data-editor-tab="'.$tab.'" and @role="tab"]');
            $this->assertSame(1, $controls->length);
            $panelId = $controls->item(0)->getAttribute('aria-controls');
            $this->assertSame(1, $xpath->query('//section[@id="'.$panelId.'" and @data-editor-panel="'.$tab.'"]')->length);
            $this->assertSame($tab === 'hero' ? 'true' : 'false', $controls->item(0)->getAttribute('aria-selected'));
        }
    }

    public function test_content_page_summarizes_changed_sections_and_existing_publish_attribution(): void
    {
        $admin = $this->admin();
        $publishedAt = now()->subDay();
        foreach (UimContent::keys() as $key => $label) {
            SiteContent::create([
                'key' => $key,
                'draft' => UimContent::defaultFor($key),
                'published' => UimContent::defaultFor($key),
                'updated_by' => $admin->id,
                'published_by' => $admin->id,
                'published_at' => $publishedAt,
            ]);
        }
        $row = SiteContent::where('key', UimContent::KEY_COUNCIL)->firstOrFail();
        $draft = $row->draft;
        $draft['logo'] = '/storage/uim/changed-logo.webp';
        $row->update(['draft' => $draft]);
        $committeeRow = SiteContent::where('key', UimContent::KEY_COMMITTEES)->firstOrFail();
        $committeeDraft = $committeeRow->draft;
        $committeeDraft[0]['name'] .= ' draft';
        $committeeRow->update(['draft' => $committeeDraft]);

        $this->actingAs($admin)->get('/admin/content')
            ->assertOk()
            ->assertSee('data-editor-tab="review"', false)
            ->assertSee('Draft review', false)
            ->assertSee('Council and hero', false)
            ->assertSee('2 sections have unpublished changes', false)
            ->assertSee('Review changes', false)
            ->assertSee('data-editor-tab-jump="review"', false)
            ->assertSee('admin/committees', false)
            ->assertSee('data-confirm-message="The following sections will go live together: Council and hero, Committees."', false)
            ->assertSee('Last published', false)
            ->assertSee($admin->name, false)
            ->assertSee('Publish', false);

        SiteContent::query()->each(fn (SiteContent $content) => $content->update(['draft' => $content->published]));
        $this->get('/admin/content')->assertOk()
            ->assertSee('There are no unpublished changes. Nothing new will go live.', false);
    }

    public function test_save_draft_preserves_uploaded_council_and_portrait_images(): void
    {
        $admin = $this->admin();
        $council = UimContent::defaultFor(UimContent::KEY_COUNCIL);
        $council['logo'] = '/storage/uim/council-logo.webp';
        $council['heroBackground'] = '/storage/uim/hero.webp';
        UimContent::saveDraft(UimContent::KEY_COUNCIL, $council, $admin);
        UimContent::saveDraft(UimContent::KEY_LEADERS, [
            ['role' => 'Adviser', 'name' => 'Adviser Name', 'photo' => '/storage/uim/adviser.webp'],
        ], $admin);

        // Text-only save (image slots are not form fields) must keep images.
        $this->actingAs($admin)->put('/admin/content', [
            'council' => [
                'shortName' => 'CHS SC · UIM',
                'welcome' => 'Welcome line',
                'title' => 'Title',
                'tagline' => 'Ne Quis Post Tergum',
                'email' => 'conahssc.nasugbu@g.batstate-u.edu.ph',
                'address' => 'BatStateU, Nasugbu',
            ],
            'leaders' => [['role' => 'Adviser', 'name' => 'Adviser Name']],
            'footer' => ['note' => 'Note'],
            'navigation' => [['label' => 'Committees', 'href' => '#committees']],
        ])->assertRedirect();

        $savedCouncil = UimContent::draftOf(UimContent::KEY_COUNCIL);
        $this->assertSame('/storage/uim/council-logo.webp', $savedCouncil['logo']);
        $this->assertSame('/storage/uim/hero.webp', $savedCouncil['heroBackground']);
        $this->assertSame('/storage/uim/adviser.webp', UimContent::draftOf(UimContent::KEY_LEADERS)[0]['photo']);
    }
}
