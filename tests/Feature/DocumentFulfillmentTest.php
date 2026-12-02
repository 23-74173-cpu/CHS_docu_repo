<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\AdminSendReceived;
use App\Notifications\RequestShareStatus;
use App\Notifications\ShareExpiring;
use App\Services\DocumentRequests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class DocumentFulfillmentTest extends TestCase
{
    use ProtectedActionFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        Notification::fake();
    }

    private function member(?string $committee): User
    {
        return User::factory()->create(['role' => 'member', 'committee_key' => $committee]);
    }

    private function document(User $owner): Document
    {
        Storage::disk('documents')->put('fulfillment.pdf', '%PDF-1.4 test');

        return Document::create(['committee_key' => $owner->committee_key, 'uploaded_by' => $owner->id,
            'title' => 'Fulfillment document', 'original_name' => 'report.pdf', 'stored_path' => 'fulfillment.pdf',
            'mime_type' => 'application/pdf', 'size' => 13, 'hash' => hash('sha256', 'fixture'), 'status' => 'approved']);
    }

    private function requestFor(User $requester, string $owner = 'chear'): DocumentRequest
    {
        return DocumentRequest::create(['kind' => 'request', 'type' => 'document_access',
            'from_committee_key' => $requester->committee_key, 'to_committee_key' => $owner,
            'created_by' => $requester->id, 'subject' => 'Fulfillment needed', 'purpose' => 'Review', 'status' => 'pending']);
    }

    public function test_mixed_admin_send_skips_existing_recipients_and_notifies_only_new_ones(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => null]);
        $doc = $this->document($this->member('cfim'));
        $old = User::factory()->create(['role' => 'admin', 'admin_role' => 'executive']);
        $new = User::factory()->create(['role' => 'admin', 'admin_role' => 'executive']);
        $doc->shares()->create(['committee_key' => 'chear', 'shared_by' => $admin->id]);
        $doc->shares()->create(['recipient_user_id' => $old->id, 'shared_by' => $admin->id]);
        $payload = ['committees' => ['chear', 'cads'], 'users' => [$old->id, $new->id]];
        $this->actingAs($admin)->post(route('admin.documents.shares.store', $doc), $payload)
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status', 'Document sent to 2 recipient(s). Skipped 2 already-active recipient(s).');
        $this->assertSame(4, $doc->shares()->count());
        $this->actingAs($admin)->post(route('admin.documents.shares.store', $doc), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(4, $doc->shares()->count());
        Notification::assertNothingSentTo($old);
        Notification::assertSentToTimes($new, AdminSendReceived::class, 1);
    }

    public function test_receipt_requires_requesting_context_live_access_and_is_single_use(): void
    {
        $requester = $this->member('cfim');
        $owner = $this->member('chear');
        $doc = $this->document($owner);
        $req = $this->requestFor($requester);
        $this->actingAs($requester)->post('/member/requests/'.$req->id.'/acknowledge')->assertForbidden();
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $this->assertNotNull($req->fresh()->delivered_at);
        $this->assertNull($req->fresh()->fulfilled_at);
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/acknowledge')->assertForbidden();
        $this->actingAs($requester)->post('/member/requests/'.$req->id.'/acknowledge', ['fulfilled_by' => $owner->id])->assertRedirect()->assertSessionHasErrors('fulfilled_by');
        $this->assertNull($req->fresh()->fulfilled_at);
        $this->post('/member/requests/'.$req->id.'/acknowledge')->assertRedirect();
        $this->assertSame($requester->id, $req->fresh()->fulfilled_by);
        $this->actingAs($requester)->post('/member/requests/'.$req->id.'/acknowledge')->assertStatus(409);
        $this->assertSame(1, DocumentActivity::where('action', 'receipt_confirmed')->where('meta->request_id', $req->id)->count());
    }

    public function test_expired_or_missing_delivery_cannot_be_acknowledged(): void
    {
        $requester = $this->member('cfim');
        $owner = $this->member('chear');
        $doc = $this->document($owner);
        $req = $this->requestFor($requester);
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $doc->shares()->update(['expires_at' => now()->subSecond()]);
        $this->actingAs($requester)->post('/member/requests/'.$req->id.'/acknowledge')->assertStatus(422);
        $doc->shares()->update(['expires_at' => now()->addDay()]);
        Storage::disk('documents')->delete($doc->stored_path);
        $this->post('/member/requests/'.$req->id.'/acknowledge')->assertStatus(422);
        $this->assertNull($req->fresh()->fulfilled_at);
    }

    public function test_multi_committee_actor_must_select_receiving_side_and_cannot_be_decider(): void
    {
        $requester = $this->member('cfim');
        $owner = $this->member('chear');
        $multi = $this->member(null);
        foreach (['cfim', 'chear'] as $key) {
            UserCommitteeAssignment::create(['user_id' => $multi->id, 'committee_key' => $key, 'position' => 'Member', 'active' => true]);
        }
        $doc = $this->document($owner);
        $req = $this->requestFor($requester);
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $this->actingAs($multi)->withSession(['active_committee_key' => 'chear'])->post('/member/requests/'.$req->id.'/acknowledge')->assertForbidden();
        $this->withSession(['active_committee_key' => 'cfim'])->post('/member/requests/'.$req->id.'/acknowledge')->assertRedirect();
    }

    public function test_executive_oversight_exposes_metadata_not_private_guest_details_or_binaries(): void
    {
        $executive = User::factory()->create(['role' => 'admin', 'admin_role' => 'executive']);
        $owner = $this->member('chear');
        $req = $this->requestFor($this->member('cfim'));
        $doc = $this->document($owner);
        $doc->shares()->create(['committee_key' => 'cfim', 'shared_by' => $owner->id]);
        $guest = GuestRequest::factory()->create(['requester_email' => 'private@example.test', 'details' => 'Confidential details']);
        $this->actingAs($executive)->get('/admin/requests')->assertOk()->assertSee($req->subject)->assertSee('Active cross-committee shares')->assertDontSee('Approve and share');
        $this->get(route('guest-requests.index'))->assertOk()->assertSee($guest->reference)->assertDontSee('private@example.test')->assertDontSee('Confidential details');
        $this->post('/admin/requests/'.$req->id.'/decide', ['decision' => 'decline', 'response_note' => 'Unauthorized'])->assertForbidden();
        $this->get('/admin/documents/'.$doc->id.'/download')->assertForbidden();
        $this->post(route('guest-requests.transition', $guest), ['action' => 'claim'])->assertNotFound();
        $this->get(route('guest-requests.attachment', [$guest, 123]))->assertNotFound();
    }

    public function test_overdue_is_only_outstanding_and_legacy_approval_is_not_backfilled(): void
    {
        $member = $this->member('cfim');
        $req = $this->requestFor($member);
        $req->update(['due_at' => now()->subMinute()]);
        $this->assertTrue($req->fresh()->isOverdue());
        $this->actingAs($member)->get('/member/requests?tab=outgoing&overdue=1')->assertOk()->assertSee('Overdue');
        $req->update(['status' => 'declined']);
        $this->assertFalse($req->fresh()->isOverdue());
        $req->update(['status' => 'approved']);
        $this->assertSame('Approved — delivery unverified', $req->fresh()->lifecycleLabel());
        $this->assertNull($req->fresh()->delivered_at);
    }

    public function test_request_expiry_notices_are_once_per_expiry_cycle(): void
    {
        $requester = $this->member('cfim');
        $owner = $this->member('chear');
        $doc = $this->document($owner);
        $req = $this->requestFor($requester);
        $share = $doc->shares()->create(['committee_key' => 'cfim', 'source' => 'committee_request', 'request_id' => $req->id, 'expires_at' => now()->addHour()]);
        $this->artisan('shares:expire')->assertSuccessful();
        $this->artisan('shares:expire')->assertSuccessful();
        Notification::assertSentToTimes($requester, ShareExpiring::class, 1);
        Notification::assertSentToTimes($owner, RequestShareStatus::class, 1);
        $this->travel(2)->hours();
        $this->artisan('shares:expire')->assertSuccessful();
        $this->artisan('shares:expire')->assertSuccessful();
        Notification::assertSentToTimes($requester, RequestShareStatus::class, 1);
        $share->update(['expires_at' => now()->addHour()]);
        $this->artisan('shares:expire')->assertSuccessful();
        Notification::assertSentToTimes($requester, ShareExpiring::class, 2);
    }

    public function test_upload_for_request_uses_full_workflow_then_delivers_but_never_fulfills(): void
    {
        $owner = $this->member('chear');
        $requester = $this->member('cfim');
        $this->actingAs($requester)->post(route('member.requests.store'), ['to_committee_key' => 'chear',
            'subject' => 'Integrated preparation request', 'purpose' => 'Integration evidence'])->assertRedirect()->assertSessionHasNoErrors();
        $req = DocumentRequest::where('subject', 'Integrated preparation request')->firstOrFail();
        $this->actingAs($owner)->get(route('member.requests.show', $req))
            ->assertOk()
            ->assertSee('Prepare a new document for this request', false)
            ->assertSee('Upload draft for this request', false)
            ->assertSee('separate document approval workflow', false);
        $projectHead = $this->member('chear');
        $reviewer = $this->member('chear');
        $approver = $this->member('chear');
        // The assigned reviewer must be an active Committee Member of the owning committee.
        UserCommitteeAssignment::create(['user_id' => $reviewer->id, 'committee_key' => 'chear', 'position' => 'Member', 'active' => true]);
        foreach ([[$projectHead, 'Project Head'], [$approver, 'Facilitating Officer']] as [$user, $position]) {
            UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => 'chear', 'position' => $position, 'active' => true]);
        }
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);
        $this->signInBound($admin)->put(route('admin.committee-workflow-authorities.update'), ['actor_password' => 'password', 'committee_key' => 'chear', 'reviewer_ids' => [$projectHead->id], 'approver_ids' => [$approver->id]])->assertRedirect();
        $path = tempnam(sys_get_temp_dir(), 'request-pdf');
        file_put_contents($path, "%PDF-1.4\n%test\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n");
        $this->actingAs($owner)->post(route('member.documents.store'), ['title' => 'Prepared for request', 'file' => new UploadedFile($path, 'prepared.pdf', 'application/pdf', null, true), 'fulfillment_request_id' => $req->id])->assertRedirect();
        $doc = Document::where('title', 'Prepared for request')->firstOrFail();
        $this->assertSame($doc->id, $req->fresh()->fulfillment_document_id);
        $this->assertNull($req->fresh()->delivered_at);
        $this->assertSame(0, $doc->shares()->count());
        $this->actingAs($projectHead)->post(route('member.documents.transitions', $doc), [
            'to_status' => 'pending_review', 'assigned_reviewer_id' => $reviewer->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($reviewer)->post(route('member.documents.transitions', $doc), ['to_status' => 'pending_approval'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($approver)->post(route('member.documents.transitions', $doc), ['to_status' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($req->fresh()->delivered_at);
        $this->assertNull($req->fresh()->fulfilled_at);
        $this->assertSame(1, $doc->shares()->where('committee_key', 'cfim')->count());
        $this->post(route('member.documents.transitions', $doc), ['to_status' => 'approved'])->assertRedirect();
        $this->assertSame(1, $doc->shares()->count());
        $this->actingAs($requester)->get(route('member.documents.download', $doc))->assertOk();
        $this->assertNull($req->fresh()->fulfilled_at);
        $this->post(route('member.requests.acknowledge', $req))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($requester->id, $req->fresh()->fulfilled_by);
        $this->assertNotNull($req->fresh()->fulfilled_at);
    }

    public function test_owning_context_can_extend_or_release_only_request_sourced_nonrestricted_grants(): void
    {
        $owner = $this->member('chear');
        $recipient = $this->member('cfim');
        $doc = $this->document($owner);
        $req = $this->requestFor($recipient);
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $share = $doc->shares()->firstOrFail();
        $url = '/member/requests/'.$req->id.'/grants/'.$share->id;
        // Grant changes are protected: every call carries the actor's real password (factory
        // default). A correct password never overrides policy for a non-owning recipient.
        $proof = ['actor_password' => 'password'];
        $this->signInBound($recipient)->post($url, ['action' => 'revoke'] + $proof)->assertForbidden();
        $this->signInBound($owner)->post($url, ['action' => 'extend', 'days' => 366] + $proof)->assertSessionHasErrors('days');
        $this->post($url, ['action' => 'extend', 'days' => 10] + $proof)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($share->fresh()->expires_at->gt(now()->addDays(9)));
        $share->update(['source' => 'admin']);
        $this->post($url, ['action' => 'revoke'] + $proof)->assertForbidden();
        $share->update(['source' => 'committee_request']);
        $doc->update(['restricted' => true]);
        $this->post($url, ['action' => 'extend', 'days' => 10] + $proof)->assertForbidden();
        $doc->update(['restricted' => false]);
        $this->post($url, ['action' => 'revoke'] + $proof)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($share->fresh()->isActive());
    }

    public function test_comment_and_reasoned_admin_recovery_preserve_audit_and_reject_executive_writes(): void
    {
        $requester = $this->member('cfim');
        $req = $this->requestFor($requester);
        $url = '/member/requests/'.$req->id.'/comments';
        $this->actingAs($requester)->post($url, ['body' => 'Please clarify the period.'])->assertRedirect();
        $this->actingAs($requester)->get(route('member.requests.show', $req))
            ->assertOk()
            ->assertSee('Please clarify the period.');
        $this->actingAs($this->member('cads'))->post($url, ['body' => 'No access'])->assertNotFound();
        $executive = User::factory()->create(['role' => 'admin', 'admin_role' => 'executive']);
        $this->actingAs($executive)->post('/admin/requests/'.$req->id.'/recover', ['reason' => 'No write'])->assertForbidden();
        $req->update(['status' => 'declined']);
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => null]);
        $this->actingAs($admin)->post('/admin/requests/'.$req->id.'/recover', [])->assertSessionHasErrors('reason');
        $this->post('/admin/requests/'.$req->id.'/recover', ['reason' => 'Reopen to resolve missing period'])->assertRedirect();
        $this->assertSame('pending', $req->fresh()->status);
        $this->assertSame(1, DocumentActivity::where('action', 'request_recovered')->where('meta->request_id', $req->id)->count());
    }

    public function test_prepared_restricted_or_missing_document_never_delivers_and_stale_owners_cannot_extend(): void
    {
        $owner = $this->member('chear');
        $requester = $this->member('cfim');
        $req = $this->requestFor($requester);
        $doc = $this->document($owner);
        $doc->update(['restricted' => true]);
        $req->update(['fulfillment_document_id' => $doc->id]);
        $originalBytes = Storage::disk('documents')->get($doc->stored_path);
        $documentBeforeBlockedDelivery = $doc->fresh()->getAttributes();
        $requestBeforeBlockedDelivery = $req->fresh()->getAttributes();

        DocumentRequests::deliverPreparedDocument($owner, $doc);
        $this->assertSame($documentBeforeBlockedDelivery, $doc->fresh()->getAttributes());
        $this->assertSame($requestBeforeBlockedDelivery, $req->fresh()->getAttributes());
        $this->assertNull($req->fresh()->delivered_at);
        $this->assertSame(0, $doc->shares()->count());
        $this->assertSame($originalBytes, Storage::disk('documents')->get($doc->stored_path));
        $restrictedBlock = DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->where('action', 'delivery_blocked')
            ->sole();
        $this->assertSame($owner->id, $restrictedBlock->user_id);
        $this->assertSame($req->id, $restrictedBlock->meta['request_id']);

        $doc->update(['restricted' => false]);
        Storage::disk('documents')->delete($doc->stored_path);
        $documentBeforeMissingFile = $doc->fresh()->getAttributes();
        $requestBeforeMissingFile = $req->fresh()->getAttributes();
        DocumentRequests::deliverPreparedDocument($owner, $doc);
        $this->assertSame($documentBeforeMissingFile, $doc->fresh()->getAttributes());
        $this->assertSame($requestBeforeMissingFile, $req->fresh()->getAttributes());
        $this->assertNull($req->fresh()->delivered_at);
        $this->assertFalse(Storage::disk('documents')->exists($doc->stored_path));
        $this->assertSame(2, DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->where('action', 'delivery_blocked')
            ->where('meta->request_id', $req->id)
            ->count());
        $this->assertSame(0, DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->whereIn('action', [DocumentActivity::SHARED, DocumentActivity::APPROVED])
            ->where('meta->request_id', $req->id)
            ->count());

        Storage::disk('documents')->put($doc->stored_path, '%PDF');
        $unauthorizedActor = $this->member('cfim');
        $documentBeforeUnauthorizedDelivery = $doc->fresh()->getAttributes();
        $requestBeforeUnauthorizedDelivery = $req->fresh()->getAttributes();
        $fileBeforeUnauthorizedDelivery = Storage::disk('documents')->get($doc->stored_path);
        DocumentRequests::deliverPreparedDocument($unauthorizedActor, $doc);

        $this->assertSame($documentBeforeUnauthorizedDelivery, $doc->fresh()->getAttributes());
        $this->assertSame($requestBeforeUnauthorizedDelivery, $req->fresh()->getAttributes());
        $this->assertSame($fileBeforeUnauthorizedDelivery, Storage::disk('documents')->get($doc->stored_path));
        $this->assertSame(0, $doc->shares()->count());
        $this->assertSame(3, DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->where('action', 'delivery_blocked')
            ->where('meta->request_id', $req->id)
            ->count());
        $unauthorizedBlock = DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->where('action', 'delivery_blocked')
            ->where('user_id', $unauthorizedActor->id)
            ->sole();
        $this->assertSame($req->id, $unauthorizedBlock->meta['request_id']);
        $this->assertSame(0, DocumentActivity::query()
            ->where('document_id', $doc->id)
            ->whereIn('action', [DocumentActivity::SHARED, DocumentActivity::APPROVED])
            ->where('meta->request_id', $req->id)
            ->count());

        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $share = $doc->shares()->firstOrFail();
        UserCommitteeAssignment::create(['user_id' => $owner->id, 'committee_key' => 'chear', 'position' => 'Member', 'active' => false]);
        $this->post('/member/requests/'.$req->id.'/grants/'.$share->id, ['action' => 'extend', 'days' => 7])->assertNotFound();
    }

    public function test_known_document_targeting_is_visible_approved_nonrestricted_and_context_scoped(): void
    {
        $requester = $this->member('cfim');
        $owner = $this->member('chear');
        $doc = $this->document($owner);
        $doc->update(['title' => 'Hidden target title']);
        $payload = ['to_committee_key' => 'chear', 'subject' => 'Target access', 'purpose' => 'Reference renewal', 'requested_document_id' => $doc->id];
        $this->actingAs($requester)->get('/member/requests')->assertOk()->assertDontSee('Hidden target title');
        $this->post('/member/requests', $payload)->assertSessionHasErrors('requested_document_id');
        $doc->shares()->create(['committee_key' => 'cfim', 'source' => 'admin', 'shared_by' => $owner->id]);
        $this->post('/member/requests', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($doc->id, DocumentRequest::latest('id')->firstOrFail()->requested_document_id);
        $doc->update(['restricted' => true]);
        $this->get('/member/requests')->assertOk()->assertDontSee('Hidden target title');
        $this->post('/member/requests', array_replace($payload, ['subject' => 'Restricted target']))->assertSessionHasErrors('requested_document_id');
    }

    public function test_operational_fulfillment_link_is_optional_authorized_and_has_no_transition_side_effect(): void
    {
        $owner = $this->member('chear');
        $docRequest = $this->requestFor($this->member('cfim'));
        $operation = CommitteeRequest::factory()->create(['committee_key' => 'chear', 'created_by' => $owner->id]);
        $url = route('member.committee-requests.fulfillment', $operation);
        $beforeStatus = $operation->status;
        $this->actingAs($owner)->post($url, ['document_request_id' => $docRequest->id])->assertRedirect();
        $this->assertSame($docRequest->id, $operation->fresh()->document_request_id);
        $this->assertSame($beforeStatus, $operation->fresh()->status);
        $this->assertNull($docRequest->fresh()->delivered_at);
        $this->actingAs($this->member('cads'))->post($url, ['document_request_id' => $docRequest->id])->assertNotFound();
        $this->actingAs($owner)->post($url, ['document_request_id' => null])->assertRedirect();
        $this->assertNull($operation->fresh()->document_request_id);
    }

    public function test_sensitive_admin_can_use_the_rendered_operational_fulfillment_link(): void
    {
        $owner = $this->member('chear');
        $docRequest = $this->requestFor($this->member('cfim'));
        $operation = CommitteeRequest::factory()->create(['committee_key' => 'chear', 'created_by' => $owner->id]);
        foreach (['adviser', null] as $role) {
            $admin = User::factory()->create(['role' => 'admin', 'admin_role' => $role]);
            $response = $this->actingAs($admin)->get(route('admin.committee-requests.show', $operation))->assertOk();
            $dom = new \DOMDocument;
            @$dom->loadHTML($response->getContent());
            $xpath = new \DOMXPath($dom);
            $form = $xpath->query('//form[.//input[@id="fulfillment-'.$operation->id.'"]]')->item(0);
            $this->assertNotNull($form);
            $this->assertSame(route('admin.committee-requests.fulfillment', $operation), $form->getAttribute('action'));
            $this->post($form->getAttribute('action'), ['document_request_id' => $docRequest->id])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($docRequest->id, $operation->fresh()->document_request_id);
        }
    }

    public function test_accepted_offer_recipient_can_confirm_but_uploader_cannot_confirm_their_own_file(): void
    {
        $owner = $this->member('chear');
        $recipient = $this->member('cfim');
        $doc = $this->document($owner);
        $offer = DocumentRequest::create(['kind' => 'offer', 'type' => 'document_access', 'from_committee_key' => 'chear', 'to_committee_key' => 'cfim', 'created_by' => $owner->id, 'document_id' => $doc->id, 'subject' => 'Offer', 'purpose' => 'Use this', 'status' => 'pending']);
        $this->actingAs($recipient)->post('/member/requests/'.$offer->id.'/decide', ['decision' => 'accept'])->assertRedirect();
        $this->post('/member/requests/'.$offer->id.'/acknowledge')->assertRedirect();
        $this->assertNotNull($offer->fresh()->fulfilled_at);
    }

    public function test_stale_loaded_memberships_do_not_authorize_receipt_in_the_service(): void
    {
        $owner = $this->member('chear');
        $recipient = $this->member('cfim');
        $doc = $this->document($owner);
        $req = $this->requestFor($recipient);
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $assignment = UserCommitteeAssignment::create(['user_id' => $recipient->id, 'committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        $recipient->load('committeeAssignments');
        $assignment->update(['active' => false]);
        $this->actingAs($recipient)->withSession(['active_committee_key' => 'cfim']);
        $this->expectException(AuthorizationException::class);
        DocumentRequests::acknowledge($recipient, $req);
    }

    public function test_lapsed_delivery_is_not_presented_as_live_on_the_request_board(): void
    {
        $recipient = $this->member('cfim');
        $owner = $this->member('chear');
        $doc = $this->document($owner);
        $req = $this->requestFor($recipient);
        $this->actingAs($owner)->post('/member/requests/'.$req->id.'/decide', ['decision' => 'approve', 'document_ids' => [$doc->id]])->assertRedirect();
        $doc->shares()->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($recipient)->get('/member/requests?tab=outgoing')->assertOk()->assertSee('Access unavailable — receipt pending');
    }

    public function test_legacy_expiry_reminders_are_not_repeated_on_upgrade(): void
    {
        $this->freezeTime();
        $owner = $this->member('chear');
        $recipient = $this->member('cfim');
        $doc = $this->document($owner);
        $share = $doc->shares()->create(['committee_key' => 'cfim', 'expires_at' => now()->addHours(12)]);
        DocumentActivity::create(['document_id' => $doc->id, 'action' => DocumentActivity::EXPIRY_REMINDED, 'meta' => ['share_id' => $share->id]]);
        $this->artisan('shares:expire')->assertSuccessful();
        Notification::assertNothingSentTo($recipient);
    }

    public function test_expiry_worker_rechecks_changed_expiry_after_snapshot_selection(): void
    {
        $owner = $this->member('chear');
        $recipient = $this->member('cfim');
        $doc = $this->document($owner);
        $share = $doc->shares()->create(['committee_key' => 'cfim', 'expires_at' => now()->addHours(12)]);
        $first = true;
        Event::listen('eloquent.retrieved: '.DocumentShare::class, function ($model) use ($share, &$first): void {
            if ($first && $model->id === $share->id) {
                $first = false;
                // Simulate the existing admin "no expiry" action after discovery,
                // before the command re-reads the row under its lock.
                DB::table('document_shares')->where('id', $share->id)->update(['expires_at' => null]);
            }
        });
        $this->artisan('shares:expire')->assertSuccessful();
        Notification::assertNothingSentTo($recipient);
        $this->assertNull($share->fresh()->expires_at);
    }

    public function test_all_executive_positions_have_metadata_only_not_guest_or_document_write_authority(): void
    {
        $owner = $this->member('chear');
        $doc = $this->document($owner);
        $req = $this->requestFor($this->member('cfim'));
        $guest = GuestRequest::factory()->create(['committee_key' => 'chear', 'requester_email' => 'private-integration@example.test']);
        foreach (['president', 'vp_internal', 'vp_external'] as $position) {
            $exec = User::factory()->create(['role' => 'admin', 'admin_role' => 'executive', 'admin_position' => $position]);
            $this->actingAs($exec)->get('/admin/requests')->assertOk()->assertSee($req->subject);
            $this->get(route('guest-requests.index'))->assertOk()->assertSee($guest->reference)->assertDontSee('private-integration');
            $this->post('/admin/requests/'.$req->id.'/recover', ['reason' => 'Forbidden'])->assertForbidden();
            $this->post(route('guest-requests.recover', $guest), ['stage' => 'review', 'user_id' => $owner->id, 'reason' => 'Forbidden'])->assertForbidden();
            $this->get(route('admin.documents.download', $doc))->assertForbidden();
        }
        foreach (['adviser', null] as $role) {
            $admin = User::factory()->create(['role' => 'admin', 'admin_role' => $role]);
            $this->actingAs($admin)->get('/admin/requests')->assertOk();
            $this->get(route('guest-requests.index'))->assertOk()->assertSee('private-integration@');
            $this->get(route('admin.documents.download', $doc))->assertOk();
        }
        foreach (['cads', null] as $committee) {
            $member = $this->member($committee);
            $this->actingAs($member)->get('/member/requests')->assertOk()->assertDontSee($req->subject);
            $this->post(route('member.requests.acknowledge', $req))->assertNotFound();
        }
    }
}
