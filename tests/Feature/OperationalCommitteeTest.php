<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalCommitteeTest extends TestCase
{
    use RefreshDatabase;

    public function test_cms_draft_edits_do_not_change_operational_committee_keys(): void
    {
        SiteContent::query()->updateOrCreate(
            ['key' => UimContent::KEY_COMMITTEES],
            [
                'draft' => [['id' => 'unpublished-committee']],
                'published' => UimContent::defaultCommittees(),
            ],
        );

        $known = UimContent::knownCommitteeIds();

        $this->assertCount(10, $known);
        $this->assertContains('cfim', $known);
        $this->assertContains('chear', $known);
        $this->assertContains('cads', $known);
        $this->assertContains('demo-cams', $known);
        $this->assertNotContains('directory-01', $known);
        $this->assertTrue(UimContent::isKnownCommitteeKey('cfim'));
        $this->assertFalse(UimContent::isKnownCommitteeKey('unpublished-committee'));
    }
}
