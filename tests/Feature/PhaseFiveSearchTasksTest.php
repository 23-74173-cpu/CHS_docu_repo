<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\Folder;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeWorkflowAuthorities;
use App\Services\FolderAccess;
use App\Services\UnifiedSearch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class PhaseFiveSearchTasksTest extends TestCase
{
    use ProtectedActionFixtures;

    private function member(string $email, string $committee, string $position = 'Member'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => User::ROLE_MEMBER,
            'committee_key' => $committee,
            'position' => $position,
        ]);

        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => $committee,
            'position' => $position,
            'active' => true,
        ]);

        return $user;
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
    }

    private function configure(string $committee, User $reviewer, User $approver): void
    {
        $adviser = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
        ]);

        $this->signInBound($adviser)
            ->put(route('admin.committee-workflow-authorities.update'), [
                'actor_password' => 'password',
                'committee_key' => $committee,
                'reviewer_ids' => [$reviewer->id],
                'approver_ids' => [$approver->id],
            ])->assertRedirect();
    }

    private function submitDocument(User $projectHead, Document $document, User $committeeMemberReviewer): void
    {
        $this->actingAs($projectHead)->post(route('member.documents.transitions', $document), [
            'to_status' => 'pending_review',
            'assigned_reviewer_id' => $committeeMemberReviewer->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function upload(User $uploader, string $committee, string $title, ?Folder $folder = null): Document
    {
        Storage::fake('documents');
        $path = tempnam(sys_get_temp_dir(), 'phase5').'.pdf';
        file_put_contents($path, "%PDF-1.4\nsearch fixture\n%%EOF");
        $payload = [
            'title' => $title,
            'description' => 'Phase five search fixture',
            'file' => new UploadedFile($path, strtolower(str_replace(' ', '-', $title)).'.pdf', 'application/pdf', null, true),
        ];
        if ($folder !== null) {
            $payload['folder_id'] = $folder->id;
        }

        $this->actingAs($uploader)->post(route('member.documents.store'), $payload)->assertRedirect();

        return Document::query()->where('title', $title)->firstOrFail();
    }

    public function test_unified_search_scopes_documents_folders_and_requests_to_active_committee(): void
    {
        $cfim = $this->member('search-cfim@example.test', 'cfim');
        $chear = $this->member('search-chear@example.test', 'chear');
        $cfimRoot = FolderAccess::committeeRoot('cfim');
        $chearRoot = FolderAccess::committeeRoot('chear');
        $cfimFolder = Folder::create([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => 'cfim',
            'root_owner_key' => 0,
            'parent_id' => $cfimRoot->id,
            'name' => 'Search Cabinet',
            'name_normalized' => 'search cabinet',
            'depth' => 1,
            'created_by' => $cfim->id,
        ]);
        Folder::create([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => 'chear',
            'root_owner_key' => 0,
            'parent_id' => $chearRoot->id,
            'name' => 'Search Cabinet',
            'name_normalized' => 'search cabinet',
            'depth' => 1,
            'created_by' => $chear->id,
        ]);

        $ownDocument = $this->upload($cfim, 'cfim', 'CFIM Search Cabinet Minutes', $cfimFolder);
        $otherDocument = $this->upload($chear, 'chear', 'CHEAR Search Cabinet Minutes');

        DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST,
            'type' => DocumentRequest::TYPE_OTHER,
            'requested_item' => 'Search Cabinet packet',
            'from_committee_key' => 'cfim',
            'to_committee_key' => 'chear',
            'created_by' => $cfim->id,
            'subject' => 'Search Cabinet request',
            'purpose' => 'Search fixture',
            'status' => DocumentRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($cfim)->get(route('member.search', ['q' => 'Search Cabinet']));
        $response->assertOk()
            ->assertSee($ownDocument->title)
            ->assertSee('Search Cabinet')
            ->assertDontSee($otherDocument->title);

        $result = UnifiedSearch::run($cfim, 'cfim', 'Search Cabinet');
        $documentIds = collect($result['groups']['documents']['items'])->pluck('title')->all();
        $this->assertSame([$ownDocument->title], $documentIds);
        $this->assertSame(1, $result['groups']['folders']['count']);
        $this->assertSame(1, $result['groups']['requests']['count']);
        $this->assertSame(1, $result['groups']['documents']['count']);
        $this->actingAs($cfim)
            ->get(route('member.documents.download', $otherDocument))
            ->assertNotFound();
        $this->actingAs($cfim)
            ->get(route('member.documents.versions.download', [$otherDocument, $otherDocument->currentVersion()->firstOrFail()]))
            ->assertNotFound();

        $otherCommitteeResult = UnifiedSearch::run($chear, 'chear', 'Search Cabinet');
        $this->assertSame([$otherDocument->title], collect($otherCommitteeResult['groups']['documents']['items'])->pluck('title')->all());
        $this->assertSame(1, $otherCommitteeResult['groups']['documents']['count']);
        $this->assertSame(1, $otherCommitteeResult['groups']['folders']['count']);
        $this->actingAs($chear)->get(route('member.search', ['q' => 'Search Cabinet']))
            ->assertOk()
            ->assertSee($otherDocument->title)
            ->assertDontSee($ownDocument->title);
    }

    public function test_search_includes_only_active_shares_in_the_selected_committee(): void
    {
        $admin = $this->admin();
        $owner = $this->member('share-search-owner@example.test', 'cads');
        $recipient = $this->member('share-search-recipient@example.test', 'cfim');
        $document = $this->upload($owner, 'cads', 'Authorized Shared Research');
        $document->update(['status' => 'approved']);
        $share = DocumentShare::create([
            'document_id' => $document->id,
            'committee_key' => 'cfim',
            'shared_by' => $admin->id,
            'source' => DocumentShare::SOURCE_ADMIN,
            'expires_at' => now()->addDay(),
        ]);

        $this->assertSame(1, UnifiedSearch::run($recipient, 'cfim', 'Authorized Shared')['groups']['documents']['count']);
        $share->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(0, UnifiedSearch::run($recipient, 'cfim', 'Authorized Shared')['groups']['documents']['count']);

        $this->actingAs($recipient)->get(route('member.search', ['q' => 'Authorized Shared']))
            ->assertOk()->assertDontSee('Authorized Shared Research');
    }

    public function test_action_center_counts_reviews_and_access_decisions_only_for_active_committee(): void
    {
        $uploader = $this->member('tasks-uploader@example.test', 'cfim');
        $projectHead = $this->member('tasks-project-head@example.test', 'cfim', 'Project Head');
        $reviewer = $this->member('tasks-reviewer@example.test', 'cfim');
        $approver = $this->member('tasks-approver@example.test', 'cfim', 'Facilitating Officer');
        $otherUploader = $this->member('tasks-other-uploader@example.test', 'chear');
        $this->configure('cfim', $projectHead, $approver);

        $document = $this->upload($uploader, 'cfim', 'Waiting for review');
        $this->submitDocument($projectHead, $document, $reviewer);

        $otherDocument = $this->upload($otherUploader, 'chear', 'Other committee review');
        $otherDocument->update(['status' => 'pending_review']);

        DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST,
            'type' => DocumentRequest::TYPE_OTHER,
            'requested_item' => 'Access item',
            'from_committee_key' => 'chear',
            'to_committee_key' => 'cfim',
            'created_by' => $otherUploader->id,
            'subject' => 'Incoming access request',
            'purpose' => 'Please review this access request.',
            'status' => DocumentRequest::STATUS_PENDING,
            'due_at' => now()->addDays(2),
        ]);

        $tasks = $this->actingAs($reviewer)->get(route('member.tasks'))
            ->assertOk()->assertSee('Waiting for review')->assertSee('Incoming access request')
            ->assertDontSee('Other committee review');

        $this->assertSame(1, $tasks['tasks']['counts']['reviews']);
        $this->assertSame(1, $tasks['tasks']['counts']['access']);
        $this->assertSame(1, $tasks['tasks']['counts']['deadlines']);
        $this->assertSame(2, $tasks['tasks']['counts']['open']);
    }

    public function test_action_center_shows_project_head_submission_and_assigned_committee_member_actions(): void
    {
        $requester = $this->member('workflow-action-requester@example.test', 'cfim');
        $projectHead = $this->member('workflow-action-project-head@example.test', 'cfim', 'Project Head');
        $reviewer = $this->member('workflow-action-reviewer@example.test', 'cfim');
        $approver = $this->member('workflow-action-approver@example.test', 'cfim', 'Facilitating Officer');
        $this->configure('cfim', $projectHead, $approver);

        $document = $this->upload($requester, 'cfim', 'Action center draft');
        $request = CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => 'workflow-action-request-1',
            'created_by' => $requester->id,
            'subject' => 'Action center request draft',
            'payload' => ['description' => 'Action center fixture.'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_DRAFT,
        ]);

        $projectHeadTasks = $this->actingAs($projectHead)->get(route('member.tasks'))
            ->assertOk()
            ->assertSee('Action center draft')
            ->assertSee('Action center request draft')
            ->assertSee('Submit to Committee Member review')
            ->assertSee('Submit for review');
        $this->assertSame(1, $projectHeadTasks['tasks']['counts']['reviews']);
        $this->assertSame(1, $projectHeadTasks['tasks']['counts']['committee']);

        $this->submitDocument($projectHead, $document, $reviewer);
        $this->actingAs($projectHead)
            ->post(route('member.committee-requests.submit', $request), ['assigned_reviewer_id' => $reviewer->id])
            ->assertRedirect();

        $reviewerTasks = $this->actingAs($reviewer)->get(route('member.tasks'))
            ->assertOk()
            ->assertSee('Action center draft')
            ->assertSee('Action center request draft')
            ->assertSee('Review assigned document')
            ->assertSee('Complete Committee Member review');
        $this->assertSame(1, $reviewerTasks['tasks']['counts']['reviews']);
        $this->assertSame(1, $reviewerTasks['tasks']['counts']['committee']);
    }

    public function test_my_tasks_does_not_give_unassigned_member_workflow_authority(): void
    {
        $uploader = $this->member('unassigned-uploader@example.test', 'cfim');
        $projectHead = $this->member('unassigned-project-head@example.test', 'cfim', 'Project Head');
        $assignedReviewer = $this->member('unassigned-assigned-reviewer@example.test', 'cfim');
        $approver = $this->member('unassigned-approver@example.test', 'cfim', 'Facilitating Officer');
        $regular = $this->member('unassigned-regular@example.test', 'cfim');
        $this->configure('cfim', $projectHead, $approver);

        $document = $this->upload($uploader, 'cfim', 'Private queue item');
        $this->submitDocument($projectHead, $document, $assignedReviewer);

        $response = $this->actingAs($regular)->get(route('member.tasks'))->assertOk()->assertDontSee('Private queue item');
        $this->assertSame(0, $response['tasks']['counts']['reviews']);
        $this->assertSame(0, $response['tasks']['counts']['open']);
        $this->assertFalse(CommitteeWorkflowAuthorities::isEligibleReviewer($regular, 'cfim'));
    }

    public function test_action_center_hides_other_committee_tasks_after_switch_and_assignment_revocation(): void
    {
        $cfimUploader = $this->member('switch-cfim-uploader@example.test', 'cfim');
        $chearUploader = $this->member('switch-chear-uploader@example.test', 'chear');
        $cfimProjectHead = $this->member('switch-cfim-project-head@example.test', 'cfim', 'Project Head');
        $chearProjectHead = $this->member('switch-chear-project-head@example.test', 'chear', 'Project Head');
        $reviewer = $this->member('switch-reviewer@example.test', 'cfim');
        $reviewer->committeeAssignments()->create([
            'committee_key' => 'chear',
            'position' => 'Member',
            'active' => true,
        ]);
        $cfimApprover = $this->member('switch-cfim-approver@example.test', 'cfim', 'Facilitating Officer');
        $chearApprover = $this->member('switch-chear-approver@example.test', 'chear', 'Facilitating Officer');
        $this->configure('cfim', $cfimProjectHead, $cfimApprover);
        $this->configure('chear', $chearProjectHead, $chearApprover);

        $cfimDocument = $this->upload($cfimUploader, 'cfim', 'CFIM private task');
        $this->submitDocument($cfimProjectHead, $cfimDocument, $reviewer);
        $chearDocument = $this->upload($chearUploader, 'chear', 'CHEAR private task');
        $this->submitDocument($chearProjectHead, $chearDocument, $reviewer);

        $this->withSession(['active_committee_key' => 'cfim'])
            ->actingAs($reviewer)
            ->get(route('member.tasks'))
            ->assertOk()
            ->assertSee('CFIM private task')
            ->assertDontSee('CHEAR private task')
            ->assertViewHas('tasks', fn (array $tasks): bool => $tasks['counts']['reviews'] === 1);

        $this->post(route('member.committee-context.update'), ['committee_key' => 'chear'])
            ->assertRedirect()
            ->assertSessionHas('active_committee_key', 'chear');

        $this->get(route('member.tasks'))
            ->assertOk()
            ->assertSee('CHEAR private task')
            ->assertDontSee('CFIM private task')
            ->assertViewHas('tasks', fn (array $tasks): bool => $tasks['counts']['reviews'] === 1);

        $reviewer->committeeAssignments()
            ->where('committee_key', 'chear')
            ->update(['active' => false]);

        $this->get(route('member.tasks'))
            ->assertOk()
            ->assertSee('CFIM private task')
            ->assertDontSee('CHEAR private task')
            ->assertSessionHas('active_committee_key', 'cfim')
            ->assertViewHas('tasks', fn (array $tasks): bool => $tasks['counts']['reviews'] === 1);
    }
}
