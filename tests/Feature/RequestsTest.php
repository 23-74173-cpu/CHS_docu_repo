<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\AdminSendReceived;
use App\Notifications\ShareExpiring;
use App\Services\CommitteeContext;
use App\Services\DocumentVersions;
use App\Services\UimContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class RequestsTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $committee = 'cfim', string $suffix = ''): User
    {
        $user = new User;
        $user->name = 'Dana '.$committee.$suffix;
        $user->email = 'dana.'.$committee.$suffix.'@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->save();
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => $committee,
            'position' => 'Member',
            'active' => true,
        ]);

        return $user;
    }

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

    private function executive(string $suffix = ''): User
    {
        $user = new User;
        $user->name = 'Executive'.$suffix;
        $user->email = 'executive'.$suffix.'@g.batstate-u.edu.ph';
        $user->password = 'executive-pass-1';
        $user->role = User::ROLE_ADMIN;
        $user->admin_role = User::ADMIN_ROLE_EXECUTIVE;
        $user->admin_position = User::ADMIN_POSITION_PRESIDENT;
        $user->save();

        return $user;
    }

    private function pdfUpload(string $name = 'report.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'reqtest').'.pdf';
        file_put_contents($path, "%PDF-1.4\n%test\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n");

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    private function uploadAs(User $user, string $title): Document
    {
        $this->actingAs($user)->post('/member/documents', [
            'title' => $title,
            'file' => $this->pdfUpload(),
        ])->assertRedirect();

        return Document::where('title', $title)->firstOrFail();
    }

    private function fileRequest(User $from, string $to = 'chear'): DocumentRequest
    {
        $this->actingAs($from)->post('/member/requests', [
            'to_committee_key' => $to,
            'subject' => 'Need figures',
            'purpose' => 'Quarterly review',
        ])->assertRedirect();

        return DocumentRequest::orderByDesc('id')->firstOrFail();
    }

    public function test_strangers_see_nothing_anywhere(): void
    {
        Storage::fake('documents');
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'Secret Budget');
        $outsider = $this->member('chear');
        $loner = $this->member('cfim', '-loner');
        $loner->committeeAssignments()->delete();
        $loner->committee_key = null;
        $loner->save();

        foreach ([$outsider, $loner] as $user) {
            $this->actingAs($user)->get("/member/documents/{$doc->id}/download")->assertNotFound();
        }
        $this->actingAs($outsider)->get('/member/documents?q=Secret')->assertOk()
            ->assertDontSee('Secret Budget', false)
            ->assertSee('0 items', false);
        $this->actingAs($loner)->get('/member/documents')->assertOk()
            ->assertDontSee('Secret Budget', false);

        // No-committee members see no requests either.
        $this->actingAs($loner)->get('/member/requests')->assertOk()
            ->assertDontSee('Need figures', false);
        $this->actingAs($loner)->post('/member/requests', [
            'to_committee_key' => 'cfim', 'subject' => 'x', 'purpose' => 'y',
        ])->assertForbidden();
    }

    public function test_request_approve_grants_scoped_seven_day_access(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $doc = $this->uploadAs($approver, 'Shared Figures');
        $doc->update(['status' => 'approved']);
        DocumentVersions::markCurrentApproved($doc, $approver);

        $req = $this->fileRequest($requester, 'chear');
        $this->assertSame(1, DocumentActivity::query()
            ->whereNull('document_id')
            ->where('user_id', $requester->id)
            ->where('action', DocumentActivity::REQUESTED)
            ->where('meta->request_id', $req->id)
            ->count());

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
            'response_note' => 'Here you go',
        ])->assertRedirect();

        $this->assertSame('approved', $req->fresh()->status);
        $share = $doc->shares()->where('committee_key', 'cfim')->firstOrFail();
        $this->assertSame('committee_request', $share->source);
        $this->assertSame(
            now()->addDays(7)->format('Y-m-d'),
            $share->expires_at->format('Y-m-d')
        );
        $this->assertSame($doc->currentVersion()->value('id'), $share->document_version_id);
        $this->assertDatabaseHas('document_activities', [
            'document_id' => $doc->id,
            'user_id' => $approver->id,
            'action' => DocumentActivity::SHARED,
        ]);
        $this->assertSame(1, DocumentActivity::query()
            ->whereNull('document_id')
            ->where('user_id', $approver->id)
            ->where('action', DocumentActivity::APPROVED)
            ->where('meta->request_id', $req->id)
            ->count());

        // Requester gains access in their selected receiving committee.
        $this->actingAs($requester)->withSession([CommitteeContext::SESSION_KEY => 'cfim'])
            ->get("/member/documents/{$doc->id}/download")->assertOk();

        // …and loses it after expiry.
        $share->update(['expires_at' => now()->subHour()]);
        $this->actingAs($requester)->withSession([CommitteeContext::SESSION_KEY => 'cfim'])
            ->get("/member/documents/{$doc->id}/download")->assertNotFound();
    }

    public function test_request_comments_and_grant_management_are_scoped_and_audited(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim', 'grant-requester');
        $approver = $this->member('chear', 'grant-approver');
        $outsider = $this->member('cads', 'grant-outsider');
        $doc = $this->uploadAs($approver, 'Request grant document');
        $doc->update(['status' => 'approved']);
        DocumentVersions::markCurrentApproved($doc, $approver);
        $request = $this->fileRequest($requester, 'chear');

        $this->actingAs($approver)->post(route('member.requests.decide', $request), [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertRedirect();
        $share = $doc->shares()->where('committee_key', 'cfim')->firstOrFail();
        $requestActivity = fn () => DocumentActivity::query()
            ->where('meta->request_id', $request->id)
            ->orderBy('id')
            ->get()
            ->map(fn (DocumentActivity $activity): array => [
                $activity->user_id,
                $activity->action,
                $activity->meta,
            ])
            ->all();

        $activityBeforeDeniedWrites = $requestActivity();
        $expiryBeforeDeniedWrite = $share->fresh()->expires_at->toIso8601String();

        $this->actingAs($outsider)->post(route('member.requests.comments', $request), [
            'body' => 'Unauthorized comment',
        ])->assertNotFound();
        // Grant management is protected; the requester's correct password never overrides policy.
        $this->signInBound($requester)->post(route('member.requests.grants', [$request, $share]), [
            'action' => 'extend',
            'days' => 14,
            'actor_password' => 'member-pass-1',
        ])->assertForbidden();

        $this->assertSame($expiryBeforeDeniedWrite, $share->fresh()->expires_at->toIso8601String());
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame($activityBeforeDeniedWrites, $requestActivity());

        $this->actingAs($approver)->post(route('member.requests.comments', $request), [
            'body' => 'Please review this grant.',
        ])->assertRedirect();
        $comment = DocumentActivity::query()
            ->whereNull('document_id')
            ->where('user_id', $approver->id)
            ->where('action', 'request_comment')
            ->where('meta->request_id', $request->id)
            ->firstOrFail();
        $this->assertSame('Please review this grant.', $comment->meta['body']);

        // Freeze the clock so the server's processing time and the expected expiry agree exactly.
        $this->freezeTime();
        $this->signInBound($approver)->post(route('member.requests.grants', [$request, $share]), [
            'action' => 'extend',
            'days' => 14,
            'actor_password' => 'member-pass-1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(now()->addDays(14)->toIso8601String(), $share->fresh()->expires_at->toIso8601String());
        $this->assertDatabaseHas('document_activities', [
            'document_id' => $doc->id,
            'user_id' => $approver->id,
            'action' => 'share_extended',
        ]);

        $this->signInBound($approver)->post(route('member.requests.grants', [$request, $share]), [
            'action' => 'revoke',
            'actor_password' => 'member-pass-1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($share->fresh()->isActive());
        $this->assertDatabaseHas('document_activities', [
            'document_id' => $doc->id,
            'user_id' => $approver->id,
            'action' => DocumentActivity::UNSHARED,
        ]);
    }

    public function test_approving_without_documents_returns_validation_error_and_keeps_request_pending(): void
    {
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $req = $this->fileRequest($requester, 'chear');

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
        ])->assertRedirect()->assertSessionHasErrors('document_ids');

        $this->assertSame(DocumentRequest::STATUS_PENDING, $req->fresh()->status);
    }

    public function test_admin_approving_without_documents_returns_validation_error(): void
    {
        $requester = $this->member('cfim');
        $req = $this->fileRequest($requester, 'chear');

        $this->actingAs($this->admin())->post("/admin/requests/{$req->id}/decide", [
            'decision' => 'approve',
        ])->assertRedirect()->assertSessionHasErrors('document_ids');

        $this->assertSame(DocumentRequest::STATUS_PENDING, $req->fresh()->status);
    }

    public function test_approval_is_not_actionable_when_no_documents_are_eligible(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $request = $this->fileRequest($requester, 'chear');
        $ineligibleDocument = $this->uploadAs($approver, 'Unapproved request document');
        $ineligibleDocument->update(['status' => 'draft']);

        self::assertTrue($request->isPending(), 'The fixture request must be pending.');
        self::assertFalse($request->isOffer(), 'The fixture request must not be an offer.');
        self::assertTrue(
            Gate::forUser($approver)->allows('decide', $request),
            'The approver must be authorized to decide the request.'
        );
        $eligibleDocumentCount = Document::visibleTo($approver)
            ->whereIn('committee_key', $approver->committeeKeys())
            ->where('restricted', false)
            ->where('status', 'approved')
            ->count();
        self::assertSame(
            0,
            $eligibleDocumentCount,
            'The approver must have no approved, non-restricted committee documents.'
        );

        $this->actingAs($approver)->get(route('member.requests.show', $request))->assertOk()
            ->assertSee('No eligible documents are available from this committee.', false)
            ->assertDontSee('name="document_ids[]"', false);
    }

    public function test_submitter_is_prompted_to_use_my_requests_for_outgoing_requests(): void
    {
        $requester = $this->member('cfim');
        $this->fileRequest($requester, 'chear');

        $this->actingAs($requester)->get('/member/requests')->assertOk()
            ->assertSee('My requests', false)
            ->assertSee('Outgoing', false);

        $this->actingAs($requester)->get('/member/requests?tab=outgoing')->assertOk()
            ->assertSee('Need figures', false);
    }

    public function test_incoming_request_empty_states_distinguish_no_records_from_no_filter_matches(): void
    {
        $member = $this->member('chear');

        $this->actingAs($member)->get('/member/requests?tab=incoming')
            ->assertOk()
            ->assertSee('No incoming requests', false)
            ->assertDontSee('No matching requests', false)
            ->assertDontSee('Reset filters', false);

        $this->actingAs($member)->get('/member/requests?tab=incoming&q=missing')
            ->assertOk()
            ->assertSee('No matching requests', false)
            ->assertSee('Clear filters', false)
            ->assertDontSee('Reset filters', false);
    }

    public function test_request_overview_and_full_detail_navigation_are_distinct(): void
    {
        $requester = $this->member('cfim');
        $request = $this->fileRequest($requester, 'chear');

        $response = $this->actingAs($requester)->get('/member/requests?tab=outgoing')->assertOk();
        $response->assertSee('DR-'.$request->id, false)
            ->assertSee('request-card-title', false)
            ->assertSee('data-open-modal="reqModal-'.$request->id.'"', false)
            ->assertSee('request-row-meta', false)
            ->assertSee('data-request-overview-modal', false)
            ->assertSee(route('member.requests.show', $request), false)
            ->assertSee('Pending', false)
            ->assertDontSee('>Confirm receipt</button>', false);

        $this->get(route('member.requests.show', $request))->assertOk()
            ->assertSee('request-workspace-page', false)
            ->assertSee('Quarterly review')
            ->assertSee('Activity history');
    }

    public function test_approver_can_only_pick_own_committee_documents(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $mine = $this->uploadAs($approver, 'Mine Doc');
        $theirs = $this->uploadAs($requester, 'Theirs Doc');
        $mine->update(['status' => 'approved']);
        $theirs->update(['status' => 'approved']);

        $req = $this->fileRequest($requester, 'chear');

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$mine->id, $theirs->id],
        ])->assertForbidden();

        $this->assertSame('pending', $req->fresh()->status);
        $this->assertSame(0, $mine->shares()->count());
    }

    public function test_decline_and_cancel_create_no_share_with_neutral_outcome(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $this->uploadAs($approver, 'Withheld Doc');

        $req = $this->fileRequest($requester, 'chear');
        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'decline',
            'response_note' => 'Not this quarter',
        ])->assertRedirect();

        $this->assertSame('declined', $req->fresh()->status);
        $this->assertSame(0, Document::firstOrFail()->shares()->count());
        $this->assertSame(1, DocumentActivity::query()
            ->where('user_id', $approver->id)
            ->where('action', DocumentActivity::DECLINED)
            ->where('meta->request_id', $req->id)
            ->count());

        // Requester sees the neutral outcome and nothing else.
        $response = $this->actingAs($requester)->get('/member/requests?tab=outgoing')->assertOk();
        $response->assertSee('Declined', false)->assertSee('Not this quarter', false);
        $response->assertDontSee('Withheld Doc', false);

        // Cancel path.
        $req2 = $this->fileRequest($requester, 'chear');
        $this->actingAs($requester)->post("/member/requests/{$req2->id}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $req2->fresh()->status);
        $this->assertSame(1, DocumentActivity::query()
            ->where('user_id', $requester->id)
            ->where('action', DocumentActivity::CANCELLED)
            ->where('meta->request_id', $req2->id)
            ->count());
    }

    public function test_only_target_committee_or_admin_can_decide(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $stranger = $this->member('cads');
        $doc = $this->uploadAs($approver, 'Gated Doc');
        $doc->update(['status' => 'approved']);

        // Outsider committee: the row itself 404s.
        $req = $this->fileRequest($requester, 'chear');
        $this->actingAs($stranger)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'decline',
            'response_note' => 'No access',
        ])->assertNotFound();

        // Requester cannot approve their own row.
        $this->actingAs($requester)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertForbidden();

        // Any member of the target committee can.
        $teammate = $this->member('chear', '-two');
        $this->actingAs($teammate)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertRedirect();
        $this->assertSame('approved', $req->fresh()->status);

        // Admin override on a fresh row.
        $req2 = $this->fileRequest($requester, 'chear');
        $this->actingAs($this->admin())->post("/admin/requests/{$req2->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertRedirect();
        $this->assertSame('approved', $req2->fresh()->status);
    }

    public function test_decision_rechecks_pending_state_inside_the_transaction(): void
    {
        $requester = $this->member('cfim');
        $req = $this->fileRequest($requester, 'chear');
        $req->update(['status' => DocumentRequest::STATUS_APPROVED]);

        $this->actingAs($this->admin())
            ->post("/admin/requests/{$req->id}/decide", ['decision' => 'decline', 'response_note' => 'Too late'])
            ->assertStatus(409);
    }

    public function test_own_committee_and_duplicate_requests_rejected(): void
    {
        $requester = $this->member('cfim');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'cfim',
            'subject' => 'Self',
            'purpose' => 'Nope',
        ])->assertSessionHasErrors('to_committee_key');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'Same Twice',
            'purpose' => 'First',
        ])->assertRedirect();

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'Same Twice',
            'purpose' => 'Second',
        ])->assertSessionHasErrors('subject');

        $this->assertSame(1, DocumentRequest::count());
    }

    public function test_structured_request_type_is_selected_from_the_target_committee_form(): void
    {
        $requester = $this->member('chear');
        $recipient = $this->member('cfim', '-recipient');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'cfim',
            'type' => 'funds',
            'subject' => 'Funding form',
            'purpose' => 'Request the published funding form.',
        ])->assertRedirect();

        $request = DocumentRequest::firstOrFail();

        $this->assertSame('funds', $request->type);
        $this->assertNull($request->requested_item);
        $this->assertSame('Funds', $recipient->notifications()->firstOrFail()->data['requested_item']);

        $this->actingAs($recipient)->get('/member/requests')->assertOk()
            ->assertSee('Funds', false);
    }

    public function test_other_request_type_requires_a_custom_requested_item(): void
    {
        $requester = $this->member('chear');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'cfim',
            'type' => 'other',
            'subject' => 'Custom request',
            'purpose' => 'Something outside the listed form.',
        ])->assertSessionHasErrors('requested_item');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'cfim',
            'type' => 'other',
            'requested_item' => 'Historical budget schedule',
            'subject' => 'Custom request',
            'purpose' => 'Something outside the listed form.',
        ])->assertRedirect();

        $request = DocumentRequest::firstOrFail();

        $this->assertSame('other', $request->type);
        $this->assertSame('Historical budget schedule', $request->requested_item);
    }

    public function test_request_type_must_be_published_for_the_selected_target_committee(): void
    {
        $requester = $this->member('cfim');

        $this->actingAs($requester)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'type' => 'funds',
            'subject' => 'Wrong form',
            'purpose' => 'This form belongs to another committee.',
        ])->assertSessionHasErrors('type');

        $this->assertSame(0, DocumentRequest::count());
    }

    public function test_request_type_uses_published_content_not_a_draft_form_definition(): void
    {
        $admin = $this->admin();
        $committees = UimContent::defaultCommittees();
        $committees[0]['form'] = 'published-funds';
        UimContent::saveDraft(UimContent::KEY_COMMITTEES, $committees, $admin);

        $requester = $this->member('chear');
        $payload = [
            'to_committee_key' => 'cfim',
            'type' => 'published-funds',
            'subject' => 'Published form',
            'purpose' => 'Use the published definition only.',
        ];

        $this->actingAs($requester)->post('/member/requests', $payload)->assertSessionHasErrors('type');

        UimContent::publishAll($admin);

        $this->actingAs($requester)->post('/member/requests', $payload)->assertRedirect();
        $this->assertSame('published-funds', DocumentRequest::firstOrFail()->type);
    }

    public function test_offer_accept_shares_and_decline_does_not(): void
    {
        Storage::fake('documents');
        $owner = $this->member('cfim');
        $target = $this->member('chear');
        $doc = $this->uploadAs($owner, 'Offered Doc');
        $doc->update(['status' => 'approved']);
        DocumentVersions::markCurrentApproved($doc, $owner);

        $this->actingAs($owner)->post("/member/documents/{$doc->id}/offers", [
            'to_committee_key' => 'chear',
            'note' => 'Useful for you',
        ])->assertRedirect();
        $offer = DocumentRequest::firstOrFail();
        $this->assertSame('offer', $offer->kind);
        $this->assertSame(1, DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->where('user_id', $owner->id)
            ->where('action', DocumentActivity::REQUESTED)
            ->where('meta->request_id', $offer->id)
            ->count());

        $this->actingAs($target)->post("/member/requests/{$offer->id}/decide", [
            'decision' => 'accept',
        ])->assertRedirect();

        $share = $doc->shares()->where('committee_key', 'chear')->firstOrFail();
        $this->assertSame('committee_offer', $share->source);
        $this->assertDatabaseHas('document_activities', [
            'document_id' => $doc->id,
            'user_id' => $target->id,
            'action' => DocumentActivity::SHARED,
        ]);
        $this->assertSame(1, DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->where('user_id', $target->id)
            ->where('action', DocumentActivity::APPROVED)
            ->where('meta->request_id', $offer->id)
            ->count());
        $this->actingAs($target)->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get("/member/documents/{$doc->id}/download")->assertOk();

        // Second offer, declined: no share.
        $doc2 = $this->uploadAs($owner, 'Declined Offer Doc');
        $doc2->update(['status' => 'approved']);
        DocumentVersions::markCurrentApproved($doc2, $owner);
        $this->actingAs($owner)->post("/member/documents/{$doc2->id}/offers", [
            'to_committee_key' => 'chear',
        ])->assertRedirect();
        $offer2 = DocumentRequest::orderByDesc('id')->firstOrFail();
        $declinedActivityCount = DocumentActivity::query()
            ->where('meta->request_id', $offer2->id)
            ->count();
        $this->actingAs($target)->post("/member/requests/{$offer2->id}/decide", [
            'decision' => 'decline',
            'response_note' => 'Not needed',
        ])->assertRedirect();
        $this->assertSame(0, $doc2->shares()->count());
        $this->assertSame(1, DocumentActivity::query()
            ->where('document_id', $doc2->id)
            ->where('user_id', $target->id)
            ->where('action', DocumentActivity::DECLINED)
            ->where('meta->request_id', $offer2->id)
            ->count());
        $this->assertGreaterThan($declinedActivityCount, DocumentActivity::query()
            ->where('meta->request_id', $offer2->id)
            ->count());
        $this->actingAs($target)->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get("/member/documents/{$doc2->id}/download")->assertNotFound();
    }

    public function test_restricted_documents_need_admin_send(): void
    {
        Storage::fake('documents');
        $owner = $this->member('cfim');
        $target = $this->member('chear');
        $doc = $this->uploadAs($owner, 'Secret Doc');
        $doc->update(['status' => 'approved', 'restricted' => true]);
        DocumentVersions::markCurrentApproved($doc, $owner);

        // Members cannot offer restricted documents.
        $this->actingAs($owner)->post("/member/documents/{$doc->id}/offers", [
            'to_committee_key' => 'chear',
        ])->assertForbidden();

        // Members cannot approve restricted documents either.
        $req = $this->fileRequest($target, 'cfim');
        $teammate = $this->member('cfim', '-two');
        $this->actingAs($teammate)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertForbidden();

        // Admin Send works and grants access.
        $this->actingAs($this->admin())->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertRedirect();
        $this->actingAs($target)->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get("/member/documents/{$doc->id}/download")->assertOk();

        // The old direct member share route is gone.
        $this->actingAs($owner)->post("/member/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
        ])->assertNotFound();
    }

    public function test_admin_can_share_a_document_directly_with_one_executive_without_cross_account_visibility(): void
    {
        Storage::fake('documents');
        Notification::fake();
        $admin = $this->admin();
        $president = $this->executive('-president');
        $vicePresident = $this->executive('-vp');
        $owner = $this->member('cfim', '-direct-share');
        $document = $this->uploadAs($owner, 'Executive briefing');
        $document->update(['status' => 'approved']);
        DocumentVersions::markCurrentApproved($document, $owner);

        $this->actingAs($admin)->post('/admin/documents/'.$document->id.'/shares', [
            'users' => [$president->id],
            'note' => 'Presidential review',
            'no_expiry' => true,
        ])->assertRedirect();

        $this->assertTrue(Document::visibleTo($president)->whereKey($document->id)->exists());
        $this->assertFalse(Document::visibleTo($vicePresident)->whereKey($document->id)->exists());
        $this->actingAs($president)->get('/admin/documents/'.$document->id.'/download')->assertOk();
        $this->actingAs($vicePresident)->get('/admin/documents/'.$document->id.'/download')->assertForbidden();
        Notification::assertSentTo($president, AdminSendReceived::class);
        Notification::assertNotSentTo($vicePresident, AdminSendReceived::class);
    }

    public function test_document_updates_preserve_restricted_state_when_flag_is_not_submitted(): void
    {
        Storage::fake('documents');
        $owner = $this->member('cfim');
        $doc = $this->uploadAs($owner, 'Protected details');
        $doc->update(['restricted' => true]);

        $this->actingAs($owner)->put("/member/documents/{$doc->id}", [
            'title' => 'Updated details',
        ])->assertRedirect();

        $this->assertTrue($doc->refresh()->restricted);

        $this->actingAs($this->admin())->put("/admin/documents/{$doc->id}", [
            'title' => 'Admin updated details',
        ])->assertRedirect();

        $this->assertTrue($doc->refresh()->restricted);
    }

    public function test_expired_direct_shares_do_not_grant_executives_access_through_historical_requests(): void
    {
        Storage::fake('documents');
        $this->freezeTime();
        $owner = $this->member('cfim');
        $creator = $this->executive('-creator');
        $decider = $this->executive('-decider');
        $document = $this->uploadAs($owner, 'Expired executive briefing');
        $request = $this->fileRequest($owner);
        $request->update([
            'document_id' => $document->id,
            'created_by' => $creator->id,
            'decided_by' => $decider->id,
            'status' => DocumentRequest::STATUS_APPROVED,
        ]);

        foreach ([$creator, $decider] as $executive) {
            $document->shares()->create([
                'recipient_user_id' => $executive->id,
                'shared_by' => $owner->id,
                'expires_at' => now()->subHour(),
            ]);
        }

        foreach ([$creator, $decider] as $executive) {
            $this->assertFalse($executive->can('view', $document));
            $this->assertFalse(Document::visibleTo($executive)->whereKey($document->id)->exists());
            $this->actingAs($executive)->get('/admin/documents/'.$document->id.'/download')->assertForbidden();
        }
    }

    public function test_revoked_direct_shares_do_not_grant_executives_access_through_historical_requests(): void
    {
        Storage::fake('documents');
        $owner = $this->member('cfim');
        $creator = $this->executive('-creator');
        $decider = $this->executive('-decider');
        $document = $this->uploadAs($owner, 'Revoked executive briefing');
        $request = $this->fileRequest($owner);
        $request->update([
            'document_id' => $document->id,
            'created_by' => $creator->id,
            'decided_by' => $decider->id,
            'status' => DocumentRequest::STATUS_APPROVED,
        ]);

        foreach ([$creator, $decider] as $executive) {
            $share = $document->shares()->create([
                'recipient_user_id' => $executive->id,
                'shared_by' => $owner->id,
            ]);
            $this->assertTrue($executive->can('view', $document));
            $share->delete();
        }

        foreach ([$creator, $decider] as $executive) {
            $this->assertFalse($executive->can('view', $document));
            $this->assertFalse(Document::visibleTo($executive)->whereKey($document->id)->exists());
        }
    }

    public function test_lapsed_direct_grants_preserve_executive_uploader_and_other_active_recipients(): void
    {
        Storage::fake('documents');
        $this->freezeTime();
        $owner = $this->member('cfim');
        $uploader = $this->executive('-uploader');
        $recipient = $this->executive('-active');
        $document = $this->uploadAs($owner, 'Independent executive grants');
        $document->update(['uploaded_by' => $uploader->id]);
        DocumentVersions::markCurrentApproved($document, $owner);
        $document->shares()->create([
            'recipient_user_id' => $uploader->id,
            'shared_by' => $owner->id,
            'expires_at' => now()->subHour(),
        ]);
        $document->shares()->create([
            'recipient_user_id' => $recipient->id,
            'shared_by' => $owner->id,
            'expires_at' => now()->addDay(),
        ]);

        foreach ([$uploader, $recipient] as $executive) {
            $this->assertTrue($executive->can('view', $document));
            $this->assertTrue(Document::visibleTo($executive)->whereKey($document->id)->exists());
            $this->actingAs($executive)->get('/admin/documents/'.$document->id.'/download')->assertOk();
        }

        $document->shares()->where('recipient_user_id', $uploader->id)->delete();
        $this->assertTrue($uploader->can('view', $document));
        $this->assertTrue($recipient->can('view', $document));
    }

    public function test_member_request_filters_can_return_only_the_results_fragment(): void
    {
        $requester = $this->member('cfim');
        $this->fileRequest($requester, 'chear')->update(['subject' => 'CFIM budget figures']);

        $other = $this->member('cads', '-other');
        $this->actingAs($other)->post('/member/requests', [
            'to_committee_key' => 'chear',
            'subject' => 'CADS travel request',
            'purpose' => 'Field trip',
        ])->assertRedirect();

        $response = $this->actingAs($this->member('chear'))
            ->withHeader('X-UIM-Fragment', 'request-results')
            ->get('/member/requests?tab=incoming&q=budget&status=pending');

        $response->assertOk()
            ->assertSee('data-request-results', false)
            ->assertSee('CFIM budget figures', false)
            ->assertDontSee('CADS travel request', false)
            ->assertDontSee('reqFiltersLabel', false);
    }

    public function test_member_request_search_is_in_header_and_preserves_tab_scope(): void
    {
        $member = $this->member('cfim');

        $this->actingAs($member)->get('/member/requests?tab=outgoing&q=budget')
            ->assertOk()
            ->assertSee('id="member-request-search"', false)
            ->assertSee('placeholder="Search document requests"', false)
            ->assertSee('name="tab" value="outgoing"', false)
            ->assertDontSee('<label for="q">Search subject or reference</label>', false);
    }

    public function test_member_request_fragment_remains_committee_scoped(): void
    {
        $requester = $this->member('cfim');
        $this->fileRequest($requester, 'chear')->update(['subject' => 'Private CFIM figures']);

        $response = $this->actingAs($this->member('cads', '-stranger'))
            ->withHeader('X-UIM-Fragment', 'request-results')
            ->get('/member/requests?tab=incoming');

        $response->assertOk()
            ->assertSee('data-request-results', false)
            ->assertDontSee('Private CFIM figures', false);
    }

    public function test_admin_request_filters_can_return_only_the_results_fragment(): void
    {
        $requester = $this->member('cfim');
        $this->fileRequest($requester, 'chear')->update(['subject' => 'CFIM budget figures']);

        $response = $this->actingAs($this->admin())
            ->withHeader('X-UIM-Fragment', 'request-results')
            ->get('/admin/requests?q=budget&status=pending&kind=request&committee=chear&sort=subject&dir=asc');

        $response->assertOk()
            ->assertSee('data-request-results', false)
            ->assertSee('CFIM budget figures', false)
            ->assertDontSee('adminReqFiltersLabel', false);
    }

    public function test_admin_request_search_is_in_header_and_keeps_current_query_filters(): void
    {
        $this->actingAs($this->admin())->get('/admin/requests?q=invoice&status=pending&kind=request&committee=chear')
            ->assertOk()
            ->assertSee('id="admin-request-search"', false)
            ->assertSee('data-header-search', false)
            ->assertSee('data-async-filter', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="kind"', false)
            ->assertSee('name="committee"', false)
            ->assertDontSee('<label for="q">Search subject or reference</label>', false);
    }

    public function test_notifications_go_to_the_right_users_only(): void
    {
        Storage::fake('documents');
        $requester = $this->member('cfim');
        $approver = $this->member('chear');
        $stranger = $this->member('cads');
        $doc = $this->uploadAs($approver, 'Notified Doc');
        $doc->update(['status' => 'approved']);

        $req = $this->fileRequest($requester, 'chear');

        // Incoming request notifies the target committee only.
        $this->assertSame(1, $approver->notifications()->count());
        $this->assertSame(0, $requester->notifications()->count());
        $this->assertSame(0, $stranger->notifications()->count());

        $this->actingAs($approver)->post("/member/requests/{$req->id}/decide", [
            'decision' => 'approve',
            'document_ids' => [$doc->id],
        ])->assertRedirect();

        // Decision notifies the creator only.
        $this->assertSame(1, $requester->notifications()->count());
        $this->assertSame(1, $approver->notifications()->count());
        $this->assertSame(0, $stranger->notifications()->count());
    }

    public function test_active_assignments_override_legacy_committee_notification_targeting(): void
    {
        $staleLegacyMember = $this->member('cfim', '-stale');
        $staleLegacyMember->committeeAssignments()->delete();
        UserCommitteeAssignment::create([
            'user_id' => $staleLegacyMember->id,
            'committee_key' => 'chear',
            'position' => 'Member',
            'active' => true,
        ]);

        $requester = $this->member('cfim');
        $this->fileRequest($requester, 'chear');
        $this->assertSame(1, $staleLegacyMember->notifications()->count());

        $otherRequester = $this->member('chear', '-other');
        $this->fileRequest($otherRequester, 'cfim');
        $this->assertSame(1, $staleLegacyMember->notifications()->count());
    }

    public function test_expiry_command_reminds_once_and_access_lapses(): void
    {
        Storage::fake('documents');
        $owner = $this->member('cfim');
        $target = $this->member('chear');
        $doc = $this->uploadAs($owner, 'Fading Doc');
        $doc->update(['status' => 'approved']);
        DocumentVersions::markCurrentApproved($doc, $owner);

        $this->actingAs($this->admin())->post("/admin/documents/{$doc->id}/shares", [
            'committees' => ['chear'],
            'expires_at' => now()->addDay()->format('Y-m-d'),
        ])->assertRedirect();

        $this->artisan('shares:expire')->assertSuccessful();
        $this->artisan('shares:expire')->assertSuccessful();

        // Exactly one reminder despite two runs (plus the admin-send notice).
        $this->assertSame(1, $target->notifications()->where('type', ShareExpiring::class)->count());
        $this->assertSame(2, $target->notifications()->count());
        $reminder = $target->notifications()->where('type', ShareExpiring::class)->firstOrFail();
        $this->assertSame(route('member.documents', ['tab' => 'shared']), $reminder->data['url']);
        $this->assertSame(0, $owner->notifications()->where('type', ShareExpiring::class)->count());

        // Still accessible before expiry…
        $this->actingAs($target)->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get("/member/documents/{$doc->id}/download")->assertOk();

        $this->travelTo(now()->addDays(2));
        $this->artisan('shares:expire')->assertSuccessful();

        // …and gone after.
        $this->actingAs($target)->withSession([CommitteeContext::SESSION_KEY => 'chear'])
            ->get("/member/documents/{$doc->id}/download")->assertNotFound();
        $this->travelBack();
    }

    public function test_direct_share_expiry_reminds_only_the_recipient_once_with_an_executive_url(): void
    {
        Storage::fake('documents');
        $this->freezeTime();
        $owner = $this->member('cfim');
        $recipient = $this->executive('-recipient');
        $otherExecutive = $this->executive('-other');
        $otherMember = $this->member('chear');
        $document = $this->uploadAs($owner, 'Direct expiry briefing');
        $share = $document->shares()->create([
            'recipient_user_id' => $recipient->id,
            'shared_by' => $owner->id,
            'expires_at' => now()->addHours(12),
        ]);
        Notification::fake();

        $this->artisan('shares:expire')->assertSuccessful();
        $this->artisan('shares:expire')->assertSuccessful();

        Notification::assertSentTo($recipient, ShareExpiring::class, function (ShareExpiring $notification) use ($recipient, $document): bool {
            return $notification->documentTitle === $document->title
                && $notification->toDatabase($recipient)['url'] === route('admin.dashboard');
        });
        Notification::assertNotSentTo([$owner, $otherExecutive, $otherMember], ShareExpiring::class);
        Notification::assertCount(1);
        $this->assertSame(1, $document->activities()->where('action', DocumentActivity::EXPIRY_REMINDED)->where('meta->share_id', $share->id)->count());

        $this->travel(13)->hours();
        $this->artisan('shares:expire')->assertSuccessful();
        $this->artisan('shares:expire')->assertSuccessful();

        Notification::assertCount(1);
        $this->assertSame(1, $document->activities()->where('action', DocumentActivity::EXPIRED)->where('meta->share_id', $share->id)->count());
        $this->travelBack();
    }
}
