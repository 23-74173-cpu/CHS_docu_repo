<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FulfillmentUiTest extends TestCase
{
    use RefreshDatabase;

    private function uiSnapshotPath(string $name): string
    {
        $directory = (string) (getenv('UIM_UI_SNAPSHOT_DIR') ?: '/tmp/opencode');
        if (($directory !== '/tmp/opencode' && ! str_starts_with($directory, '/tmp/opencode/')) || ! is_dir($directory)) {
            throw new \LogicException('UIM_UI_SNAPSHOT_DIR must be an existing private /tmp/opencode directory.');
        }

        return $directory.'/uim-ui-'.$name.'.html';
    }

    public function test_role_specific_fulfillment_pages_render_labels_and_nonnested_forms(): void
    {
        Storage::fake('documents');
        $member = User::factory()->create(['name' => 'Fictional CHEAR member', 'role' => 'member', 'committee_key' => 'chear']);
        $requester = User::factory()->create(['name' => 'Fictional CFIM requester', 'role' => 'member', 'committee_key' => 'cfim']);
        $admin = User::factory()->create(['name' => 'Fictional admin', 'role' => 'admin', 'admin_role' => null]);
        $executive = User::factory()->create(['name' => 'Fictional executive', 'role' => 'admin', 'admin_role' => 'executive']);
        DocumentRequest::create(['kind' => 'request', 'type' => 'document_access', 'created_by' => $requester->id,
            'from_committee_key' => 'cfim', 'to_committee_key' => 'chear', 'subject' => 'Fictional fulfillment UI request', 'purpose' => 'Synthetic browser verification', 'status' => 'pending']);
        $guest = GuestRequest::factory()->create(['committee_key' => 'cads', 'requester_name' => 'Fictional guest', 'requester_email' => 'fictional@example.test']);
        $guest->update(['raw_payload' => ['cads' => [
            'position_category' => 'Researcher',
            'specified_position' => 'Student investigator',
            'document_types' => ['Request letter', 'Endorsement'],
            'project_title' => 'Fictional project',
            'finalization_status' => 'Final copy',
            'document_url' => 'https://example.test/fictional-document',
        ], 'answers' => ['Project title' => ['Fictional project']]]]);
        CouncilRosterEntry::factory()->create(['name' => 'Fictional roster member', 'email' => 'roster@example.test', 'committee_key' => 'cfim', 'active' => true]);
        $reviewer = User::factory()->create(['name' => 'Fictional guest reviewer', 'role' => 'member', 'committee_key' => 'cads']);
        UserCommitteeAssignment::create(['user_id' => $reviewer->id, 'committee_key' => 'cads', 'position' => 'Project Head', 'active' => true]);
        CommitteeWorkflowAuthority::create(['user_id' => $reviewer->id, 'committee_key' => 'cads', 'stage' => 'review', 'active' => true]);
        $guestDelivery = GuestRequest::factory()->create([
            'committee_key' => 'chear', 'status' => GuestRequest::APPROVED, 'email_verified' => true,
            'requester_name' => 'Fictional delivery guest', 'requester_email' => 'delivery@example.test',
        ]);
        $guestDeliveryReviewer = User::factory()->create(['name' => 'Fictional CHEAR reviewer', 'role' => 'member', 'committee_key' => 'chear']);
        UserCommitteeAssignment::create(['user_id' => $guestDeliveryReviewer->id, 'committee_key' => 'chear', 'position' => 'Project Head', 'active' => true]);
        CommitteeWorkflowAuthority::create(['user_id' => $guestDeliveryReviewer->id, 'committee_key' => 'chear', 'stage' => 'review', 'active' => true]);
        $deliveryApprover = User::factory()->create(['name' => 'Fictional CHEAR approver', 'role' => 'member', 'committee_key' => 'chear']);
        UserCommitteeAssignment::create(['user_id' => $deliveryApprover->id, 'committee_key' => 'chear', 'position' => 'Facilitating Officer', 'active' => true]);
        CommitteeWorkflowAuthority::create(['user_id' => $deliveryApprover->id, 'committee_key' => 'chear', 'stage' => 'approval', 'active' => true]);
        $deliveryRoster = CouncilRosterEntry::factory()->create(['email' => 'delivery@example.test', 'committee_key' => 'chear', 'active' => true]);
        $guestDelivery->update([
            'reviewer_id' => $guestDeliveryReviewer->id,
            'approval_assignee_id' => $deliveryApprover->id,
            'email_confirmed_by' => $deliveryApprover->id,
            'email_confirmed_at' => now(),
            'roster_entry_id' => $deliveryRoster->id,
            'eligibility_status' => 'verified',
        ]);
        $adviser = User::factory()->create(['name' => 'Fictional Adviser', 'role' => 'admin', 'admin_role' => 'adviser']);
        $cads = User::factory()->create(['name' => 'Fictional CADS member', 'role' => 'member', 'committee_key' => 'cads']);
        $unassigned = User::factory()->create(['name' => 'Fictional unassigned', 'role' => 'member', 'committee_key' => null]);
        $multi = User::factory()->create(['name' => 'Fictional multi-committee', 'role' => 'member', 'committee_key' => null]);
        foreach (['cfim', 'chear'] as $key) {
            UserCommitteeAssignment::create(['user_id' => $multi->id, 'committee_key' => $key, 'position' => 'Member', 'active' => true]);
        }
        Storage::disk('documents')->put('ui-synthetic.pdf', '%PDF-1.4 synthetic');
        $approvedDocument = Document::create(['committee_key' => 'chear', 'uploaded_by' => $member->id, 'title' => 'Fictional approved document',
            'original_name' => 'ui-synthetic.pdf', 'stored_path' => 'ui-synthetic.pdf', 'mime_type' => 'application/pdf', 'size' => 18,
            'hash' => hash('sha256', 'synthetic'), 'status' => 'approved']);
        $approvedDocument->shares()->create(['committee_key' => 'cfim', 'shared_by' => $deliveryApprover->id, 'source' => 'admin', 'expires_at' => now()->addDays(5)]);
        CommitteeRequest::factory()->create(['committee_key' => 'chear', 'created_by' => $member->id, 'subject' => 'Fictional operational request']);
        $pages = [
            'member' => [$member, '/member/requests?q=Fictional', 'Upload draft for this request'],
            'admin' => [$admin, '/admin/requests?q=Fictional', 'Recover request'],
            'admin-search' => [$admin, '/admin/documents?q=Fictional', 'Upload document'],
            'guest' => [$admin, route('guest-requests.show', $guest), 'Recover guest review'],
            'guest-review' => [$reviewer, route('guest-requests.show', $guest), 'Claim review'],
            'guest-delivery' => [$deliveryApprover, route('guest-requests.show', $guestDelivery), 'Queue delivery'],
            'roster' => [$adviser, route('council-roster.index'), 'Council roster'],
            'executive' => [$executive, route('guest-requests.index'), 'Guest request oversight'],
            'cfim' => [$requester, '/member/requests?tab=outgoing', 'Fictional fulfillment UI request'],
            'cads' => [$cads, '/member/requests', 'Document requests'],
            'unassigned' => [$unassigned, '/member/requests', 'Document requests'],
            'multi' => [$multi, '/member/requests?tab=outgoing&q=Fictional', 'Fictional fulfillment UI request'],
            'documents-member' => [$member, '/member/documents?folder=unfiled&tab=approved', 'Fictional approved document'],
            'documents-admin' => [$admin, '/admin/documents', 'Documents'],
            'documents-adviser' => [$adviser, '/admin/documents', 'Documents'],
            'committee' => [$member, '/member/committee-requests', 'Fictional operational request'],
            'committee-admin' => [$adviser, '/admin/committee-requests', 'Fictional operational request'],
            'cms' => [$adviser, '/admin/content', 'Site content'],
        ];
        foreach ($pages as $name => [$user, $url, $label]) {
            $bufferLevel = ob_get_level();
            $response = $this->actingAs($user)->get($url)->assertOk()->assertSee($label);
            $this->assertSame($bufferLevel, ob_get_level(), 'Rendering '.$name.' must not leak output buffers.');
            $html = $response->getContent();
            if ($name === 'member') {
                $this->assertStringContainsString('fulfillment-callout', $html);
            }
            $dom = new \DOMDocument;
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(0, $xpath->query('//form//form')->length);
            $ids = [];
            foreach ($xpath->query('//*[@id]') as $element) {
                $id = $element->getAttribute('id');
                $this->assertArrayNotHasKey($id, $ids, 'Duplicate HTML id: '.$id);
                $ids[$id] = true;
            }
            foreach ($xpath->query('//textarea | //select | //input[not(@type="hidden") and not(@type="checkbox")]') as $input) {
                $id = $input->getAttribute('id');
                $this->assertNotSame('', $id, 'Visible fields must have explicit labels: '.$dom->saveHTML($input));
                $this->assertGreaterThan(0, $xpath->query('//label[@for="'.$id.'"]')->length, 'No label for: '.$dom->saveHTML($input));
            }
            if (getenv('UIM_UI_SNAPSHOTS') === '1') {
                $html = preg_replace('/(name="_token"\s+value=")[^"]*/', '$1synthetic-token', $html);
                $html = preg_replace('/(<meta name="csrf-token" content=")[^"]*/', '$1synthetic-token', $html);
                file_put_contents($this->uiSnapshotPath($name), $html);
            }
        }

        $requestPage = $this->actingAs($member)->get('/member/requests?q=Fictional')->assertOk();
        if (getenv('UIM_UI_SNAPSHOTS') === '1') {
            $html = preg_replace('/(name="_token"\s+value=")[^"]*/', '$1synthetic-token', $requestPage->getContent());
            $html = preg_replace('/(<meta name="csrf-token" content=")[^"]*/', '$1synthetic-token', $html);
            file_put_contents($this->uiSnapshotPath('requests-member'), $html);
        }

        $guestResponse = $this->actingAs($reviewer)->get(route('guest-requests.show', $guest))->assertOk();
        if (getenv('UIM_UI_SNAPSHOTS') === '1') {
            $html = preg_replace('/(name="_token"\s+value=")[^"]*/', '$1synthetic-token', $guestResponse->getContent());
            $html = preg_replace('/(<meta name="csrf-token" content=")[^"]*/', '$1synthetic-token', $html);
            file_put_contents($this->uiSnapshotPath('guest-review'), $html);
        }
        $guestDeliveryResponse = $this->actingAs($deliveryApprover)->get(route('guest-requests.show', $guestDelivery))->assertOk();
        if (getenv('UIM_UI_SNAPSHOTS') === '1') {
            $html = preg_replace('/(name="_token"\s+value=")[^"]*/', '$1synthetic-token', $guestDeliveryResponse->getContent());
            $html = preg_replace('/(<meta name="csrf-token" content=")[^"]*/', '$1synthetic-token', $html);
            file_put_contents($this->uiSnapshotPath('guest-delivery'), $html);
        }

        $this->assertFalse($executive->can('view', $guest));
    }
}
