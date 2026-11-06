<?php

namespace Tests\Unit;

use App\Services\UimContent;
use PHPUnit\Framework\TestCase;

class UimContentTest extends TestCase
{
    public function test_defaults_cover_every_content_key(): void
    {
        foreach (array_keys(UimContent::keys()) as $key) {
            $this->assertNotNull(UimContent::defaultFor($key), "missing default for {$key}");
        }
        $this->assertNull(UimContent::defaultFor('nope'));
    }

    public function test_default_committees_preserve_order_and_hierarchy(): void
    {
        $committees = UimContent::defaultCommittees();
        $this->assertCount(10, $committees);
        $this->assertSame('cfim', $committees[0]['id']);
        $this->assertSame('funds', $committees[0]['form']);
        $this->assertSame('assistance', $committees[1]['form']);
        $this->assertSame('tracking', $committees[2]['form']);

        $ranks = array_column($committees[0]['members'], 'rank');
        $sorted = $ranks;
        sort($sorted);
        $this->assertSame($sorted, $ranks);
    }

    public function test_strip_emails_removes_private_addresses_recursively(): void
    {
        $dirty = UimContent::defaultCommittees();
        $dirty[0]['members'][0]['email'] = 'private@g.batstate-u.edu.ph';
        $dirty[0]['head']['email'] = 'head@g.batstate-u.edu.ph';

        $clean = UimContent::stripEmails($dirty);

        $this->assertStringNotContainsString('private@g.batstate-u.edu.ph', json_encode($clean));
        $this->assertStringNotContainsString('head@g.batstate-u.edu.ph', json_encode($clean));
        $this->assertSame($dirty[0]['members'][0]['name'], $clean[0]['members'][0]['name']);
    }

    public function test_resolve_slot_accepts_only_known_shapes(): void
    {
        $this->assertSame(['council', ['heroBackground']], UimContent::resolveSlot('hero'));
        $this->assertSame(['leaders', [2, 'photo']], UimContent::resolveSlot('leader:2'));
        $this->assertSame(['committees', ['committee:cfim', 'logo']], UimContent::resolveSlot('logo:cfim'));
        $this->assertSame(['committees', ['committee:cfim', 'head', 'photo']], UimContent::resolveSlot('head:cfim'));
        $this->assertSame(
            ['committees', ['committee:cfim', 'members', 3, 'photo']],
            UimContent::resolveSlot('member:cfim:3')
        );

        $this->assertNull(UimContent::resolveSlot('nope'));
        $this->assertNull(UimContent::resolveSlot('member:cfim'));
        $this->assertNull(UimContent::resolveSlot('logo:CFIM!'));
        $this->assertNull(UimContent::resolveSlot('../../etc/passwd'));
    }

    public function test_member_photo_slot_is_stable_when_roster_order_changes(): void
    {
        $member = ['name' => 'Alex Member', 'position' => 'Secretary', 'rank' => 3];

        $this->assertSame(
            UimContent::memberPhotoSlot('cfim', $member),
            UimContent::memberPhotoSlot('cfim', $member),
        );
        $this->assertSame(
            ['committees', ['committee:cfim', 'member-id:'.UimContent::memberPhotoId('cfim', $member), 'photo']],
            UimContent::resolveSlot(UimContent::memberPhotoSlot('cfim', $member)),
        );
    }

    public function test_member_photo_slot_prefers_persisted_member_identity(): void
    {
        $member = [
            'member_id' => 'member-001',
            'name' => 'Renamed Member',
            'position' => 'Secretary',
            'rank' => 3,
        ];

        $this->assertSame('member-001', UimContent::memberPhotoId('cfim', $member));
        $this->assertSame('member:cfim:member-001', UimContent::memberPhotoSlot('cfim', $member));
    }

    public function test_media_reference_search_keeps_nested_draft_or_published_assets(): void
    {
        $path = '/storage/uim/old-image.webp';

        $this->assertTrue(UimContent::referencesMediaPath(['committee' => ['logo' => $path]], $path));
        $this->assertTrue(UimContent::referencesMediaPath([['members' => [['photo' => $path]]]], $path));
        $this->assertTrue(UimContent::referencesMediaPath(['published' => 'https://example.test'.$path], $path));
        $this->assertFalse(UimContent::referencesMediaPath(['photo' => '/storage/uim/other.webp'], $path));
        $this->assertFalse(UimContent::referencesMediaPath(['photo' => null], $path));
    }
}
