<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommitteeRequestDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function viewer(): User
    {
        return User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
    }

    /**
     * Guard against slot-content markup leaking outside the shared panel shell
     * (for example a leftover </div> from the pre-<x-modal> hand-rolled markup).
     * Each dialog must expose exactly one direct panel child, and any footer
     * must remain nested inside that panel rather than becoming a flex sibling.
     */
    private function assertModalShellsNestPanelsAndFooters(string $html, string $context): void
    {
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);
        $hasClass = static fn (string $class): string => sprintf(
            'contains(concat(" ", normalize-space(@class), " "), " %s ")',
            $class,
        );

        $modals = $xpath->query(sprintf('//*[%s]', $hasClass('uim-modal')));
        $this->assertGreaterThan(0, $modals->length, $context.': expected at least one modal shell');

        foreach ($modals as $modal) {
            $panels = $xpath->query(sprintf('./*[%s]', $hasClass('uim-modal-panel')), $modal);
            $this->assertSame(1, $panels->length, $context.': each modal shell must have exactly one direct panel child');

            $panel = $panels->item(0);
            foreach ($xpath->query(sprintf('.//*[%s]', $hasClass('uim-modal-foot')), $modal) as $footer) {
                $inside = false;
                for ($node = $footer->parentNode; $node !== null; $node = $node->parentNode) {
                    if ($node === $panel) {
                        $inside = true;
                        break;
                    }
                }
                $this->assertTrue($inside, $context.': modal footer must stay nested inside the panel');
            }
        }
    }

    private function submission(): CommitteeRequest
    {
        Storage::fake('documents');
        Storage::disk('documents')->put('committee-requests/fixture/a.pdf', "%PDF-1.4\nFixture PDF");
        Storage::disk('documents')->put('committee-requests/fixture/b.txt', 'Fixture text');

        return CommitteeRequest::factory()->create([
            'committee_key' => 'cfim', 'source' => 'imported', 'created_by' => null,
            'requester_name' => 'Fixture Requester', 'requester_email' => 'fixture@example.test',
            'payload' => [
                'description' => "Position: Treasurer\nProject/Event Title: Fixture Project\nAdditional remarks without a label",
                'amount' => 1234.5, 'event_date' => '2026-10-20',
                'attachments' => [
                    ['path' => 'committee-requests/fixture/a.pdf', 'name' => 'Resolution.pdf', 'mime' => 'application/pdf', 'size' => 24],
                    ['path' => 'committee-requests/fixture/b.txt', 'name' => 'Receipts.txt', 'mime' => 'text/plain', 'size' => 12],
                ],
                'import_attachment_references' => [
                    ['drive_file_id' => 'file-a', 'name' => 'Resolution.pdf', 'status' => 'available'],
                    ['drive_file_id' => 'file-b', 'name' => 'Receipts.txt', 'status' => 'available'],
                    ['drive_file_id' => 'file-c', 'name' => 'Missing.pdf', 'status' => 'unavailable'],
                ],
            ],
        ]);
    }

    private function addVisualHistory(CommitteeRequest $submission): void
    {
        foreach ([
            ['submitted', ['note' => 'Request entered the workflow.']],
            ['remarks_updated', ['remarks' => 'This is a deliberately long temporary history note to check that metadata and notes wrap beside the timeline rail without the vertical line crossing their text at narrow and wide viewports.']],
            ['review_started', ['reviewer' => 'Fixture reviewer']],
        ] as [$action, $meta]) {
            $submission->activities()->create([
                'action' => $action,
                'meta' => $meta,
            ]);
        }
    }

    public function test_list_overview_is_compact_and_full_request_details_live_on_the_workspace(): void
    {
        $submission = $this->submission();
        if (getenv('UIM_REQUEST_UI_VISUAL_HISTORY') === '1') {
            $this->addVisualHistory($submission);
        }
        $viewer = $this->viewer();
        $response = $this->actingAs($viewer)->get(route('member.committee-requests'));
        $response->assertOk()->assertSee('data-request-overview-modal', false)
            ->assertSee('cr-card-title', false)->assertSee($submission->subject)->assertSee($submission->reference())
            ->assertSee('Fixture Requester')->assertSee('View details')
            ->assertDontSee('role="tablist"', false)->assertDontSee('data-request-file-tab', false)
            ->assertDontSee('Resolution.pdf')->assertDontSee('committee-requests/fixture', false);
        $this->assertSame(1, substr_count($response->getContent(), 'data-request-overview-modal="data-request-overview-modal"'));

        $workspace = $this->get(route('member.committee-requests.show', $submission));
        $workspace->assertOk()->assertSee('cr-workspace', false)
            ->assertSee('Submitted details')->assertSee('Fixture Project')->assertSee('Additional remarks without a label')
            ->assertSee('1,234.50')->assertSee('Resolution.pdf')->assertSee('Receipts.txt')->assertSee('Missing.pdf')
            ->assertSee('file-c')->assertSee('CM Review')->assertSee('FO Decision')
            ->assertDontSee('committee-requests/fixture', false);
        $this->assertSame(
            substr_count($workspace->getContent(), '<details class="request-consent-evidence"') + 1,
            substr_count($workspace->getContent(), '<details'),
        );
        $this->assertStringNotContainsString('<iframe', $workspace->getContent());
    }

    public function test_each_file_is_independently_authorized_and_downloadable(): void
    {
        $submission = $this->submission();
        $this->actingAs($this->viewer());
        $this->get(route('member.committee-requests.attachments.show', [$submission, 0]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('member.committee-requests.attachments.show', [$submission, 1, 'download' => 1]))
            ->assertOk()->assertDownload('Receipts.txt')->assertStreamedContent('Fixture text');
        $this->get(route('member.committee-requests.attachments.show', [$submission, 2]))->assertNotFound();
        $this->get(route('member.committee-requests.attachments.show', [$submission, 99]))->assertNotFound();
        $this->get(route('member.committee-requests.attachment', $submission))->assertOk()->assertDownload('Resolution.pdf');

        $outsider = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'chear']);
        $this->actingAs($outsider)->get(route('member.committee-requests.attachments.show', [$submission, 0]))->assertNotFound();
    }

    public function test_admin_file_access_uses_existing_policy_and_unsupported_types_are_download_only(): void
    {
        $submission = $this->submission();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);
        $this->actingAs($admin)->get(route('admin.committee-requests.show', $submission))
            ->assertOk()->assertSee('cr-workspace', false)->assertSee('Supporting files');
        $this->get(route('admin.committee-requests.attachments.show', [$submission, 1]))->assertOk()->assertDownload('Receipts.txt');
        $executive = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_PRESIDENT]);
        $this->actingAs($executive)->get(route('admin.committee-requests.attachments.show', [$submission, 0]))->assertNotFound();
    }

    public function test_legacy_single_files_and_missing_storage_are_handled_without_public_paths(): void
    {
        $submission = $this->submission();
        $submission->update(['payload' => ['attachment' => ['path' => 'committee-requests/fixture/b.txt', 'name' => 'Legacy.txt', 'mime' => 'text/plain']]]);
        $this->actingAs($this->viewer())->get(route('member.committee-requests.attachments.show', [$submission, 0]))->assertOk()->assertDownload('Legacy.txt');
        Storage::disk('documents')->delete('committee-requests/fixture/b.txt');
        $this->get(route('member.committee-requests.attachments.show', [$submission, 0]))->assertNotFound();
    }

    public function test_legacy_download_skips_an_unavailable_first_reference(): void
    {
        $submission = $this->submission();
        $payload = $submission->payload;
        array_unshift($payload['import_attachment_references'], ['name' => 'Unavailable.pdf', 'drive_file_id' => 'unavailable-first', 'status' => 'unavailable']);
        $submission->update(['payload' => $payload]);
        $this->actingAs($this->viewer())->get(route('member.committee-requests.attachment', $submission))
            ->assertOk()->assertDownload('Resolution.pdf');
        $this->get(route('member.committee-requests.attachments.show', [$submission, 0]))->assertNotFound();
        $this->get(route('member.committee-requests.attachments.show', [$submission, 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_terminal_override_does_not_invent_completed_project_head_review(): void
    {
        $submission = $this->submission();
        $submission->update(['status' => 'declined', 'workflow_stage' => 'declined', 'decided_at' => now(), 'response_note' => 'Emergency fixture decision.']);
        $this->actingAs($this->viewer())->get(route('member.committee-requests.show', $submission))->assertOk()
            ->assertSee('Declined')->assertSee('Not reached')->assertSee('Emergency fixture decision.');
    }

    public function test_preview_does_not_trust_a_pdf_filename_or_declared_mime(): void
    {
        $submission = $this->submission();
        Storage::disk('documents')->put('committee-requests/fixture/a.pdf', '<html><script>alert(1)</script></html>');
        $this->actingAs($this->viewer())->get(route('member.committee-requests.attachments.show', [$submission, 0]))
            ->assertOk()->assertDownload('Resolution.pdf')->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_guests_cannot_fetch_preview_files_and_empty_requests_have_a_clear_state(): void
    {
        $submission = $this->submission();
        $this->get(route('member.committee-requests.attachments.show', [$submission, 0]))->assertRedirect(route('login'));
        $this->get(route('admin.committee-requests.attachments.show', [$submission, 0]))->assertRedirect(route('login'));
        $submission->update(['payload' => ['description' => '<script>not executable</script>', 'event_date' => 'Unknown date']]);
        $this->actingAs($this->viewer())->get(route('member.committee-requests.show', $submission))->assertOk()
            ->assertSee('No documents attached')->assertSee('<script>not executable</script>')
            ->assertDontSee('<script>not executable</script>', false)->assertSee('Unknown date');
    }

    public function test_image_preview_and_download_serve_the_same_private_file(): void
    {
        $submission = $this->submission();
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII=');
        Storage::disk('documents')->put('committee-requests/fixture/c.png', $bytes);
        $submission->update(['payload' => ['attachment' => ['path' => 'committee-requests/fixture/c.png', 'name' => 'Budget.png', 'mime' => 'image/png']]]);
        $this->actingAs($this->viewer())->get(route('member.committee-requests.attachments.show', [$submission, 0]))
            ->assertOk()->assertHeader('Content-Type', 'image/png')->assertStreamedContent($bytes);
        $this->get(route('member.committee-requests.attachments.show', [$submission, 0, 'download' => 1]))
            ->assertOk()->assertDownload('Budget.png')->assertStreamedContent($bytes);
    }

    public function test_cancelled_request_does_not_claim_a_final_approval_decision(): void
    {
        $submission = $this->submission();
        $submission->update(['status' => 'cancelled', 'workflow_stage' => 'cancelled', 'decided_at' => now()]);
        $this->actingAs($this->viewer())->get(route('member.committee-requests.show', $submission))->assertOk()
            ->assertSee('Request cancelled.')->assertSee('Not reached')->assertDontSee('Record final decision');
    }

    public function test_browser_fixture_pages_keep_real_blade_and_permission_gates(): void
    {
        $submission = $this->submission();
        Storage::disk('documents')->put('committee-requests/fixture/c.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='));
        $payload = $submission->payload;
        $payload['attachments'][] = ['path' => 'committee-requests/fixture/c.png', 'name' => 'Budget.png', 'mime' => 'image/png', 'size' => 68];
        array_splice($payload['import_attachment_references'], 2, 0, [['drive_file_id' => 'file-image', 'name' => 'Budget.png', 'status' => 'available']]);
        $submission->update(['payload' => $payload]);
        $ordinary = $this->viewer();
        $reviewer = $this->viewer();
        $approver = $this->viewer();
        foreach ([[$reviewer, 'Project Head', 'review'], [$approver, 'Facilitating Officer', 'approval']] as [$user, $position, $stage]) {
            UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => 'cfim', 'position' => $position, 'active' => true]);
            CommitteeWorkflowAuthority::create(['user_id' => $user->id, 'committee_key' => 'cfim', 'stage' => $stage, 'active' => true]);
        }
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);
        $directory = getenv('UIM_REQUEST_UI_ARTIFACTS');
        if ($directory !== false) {
            $this->assertStringStartsWith('/tmp/opencode/request-ui-', $directory);
            $this->assertDirectoryExists($directory);
        }
        foreach (['member' => $ordinary, 'reviewer' => $reviewer, 'admin' => $admin, 'approver' => $approver] as $role => $user) {
            if (getenv('UIM_REQUEST_UI_VISUAL_HISTORY') === '1') {
                $this->addVisualHistory($submission);
            }
            if ($role === 'approver') {
                $submission->update(['workflow_stage' => 'approval', 'assigned_to' => $reviewer->id, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'approval_assignee_id' => $approver->id, 'approval_assignment_id' => $approver->activeCommitteeAssignments()->sole()->id, 'approval_assigned_at' => now()]);
            }
            $prefix = $role === 'admin' ? 'admin' : 'member';
            $list = $this->actingAs($user)->get(route($prefix.'.committee-requests'));
            $list->assertOk()->assertSee('cr-card-title', false)->assertSee('data-request-overview-modal', false)
                ->assertSee($submission->subject)->assertDontSee('Claim and start review')->assertDontSee('Record final decision');
            if ($directory !== false) {
                file_put_contents($directory.'/'.$role.'-list.html', $list->getContent());
            }
            $response = $this->get(route($prefix.'.committee-requests.show', $submission));
            $response->assertOk()->assertSee('cr-workspace', false)->assertSee($submission->subject);
            if ($role === 'member') {
                $response->assertDontSee('Claim and start review')->assertDontSee('Record final decision');
            }
            if ($role === 'reviewer') {
                $response->assertSee('Claim and start review')->assertSee('cr-a-comment-form', false);
            }
            if ($role === 'approver') {
                $response->assertSee('Record final decision');
            }
            $this->assertModalShellsNestPanelsAndFooters($response->getContent(), $role);
            if ($directory !== false) {
                file_put_contents($directory.'/'.$role.'.html', $response->getContent());
            }
        }
    }
}
