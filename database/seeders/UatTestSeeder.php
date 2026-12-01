<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\CommitteeRequestUpdated;
use App\Services\FolderAccess;
use App\Services\FolderProvisioner;
use App\Support\QaStoragePath;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;

class UatTestSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed deterministic, fictional accounts for local UAT only.
     */
    public function run(): void
    {
        $unifiedBrowser = env('UIM_UNIFIED_QA') === '1'
            && env('UIM_QA_ROLE') === 'browser'
            && preg_match('/^test_uim_[a-z0-9_]{1,48}$/', (string) config('database.connections.mysql.database'))
            && config('database.connections.mysql.database') === env('UIM_QA_BROWSER_DB');
        $unifiedBrowserWrite = env('UIM_UNIFIED_QA') === '1'
            && env('UIM_QA_ROLE') === 'browser-write'
            && preg_match('/^test_uim_[a-z0-9_]{1,48}$/', (string) config('database.connections.mysql.database'))
            && config('database.connections.mysql.database') === env('UIM_QA_BROWSER_WRITE_DB')
            && env('UIM_QA_ALLOW_BROWSER_FIXTURES') === '1';
        $unifiedPhpunit = env('UIM_UNIFIED_QA') === '1'
            && env('UIM_QA_ROLE') === 'phpunit'
            && env('UIM_QA_ALLOW_TESTS') === '1'
            && env('UIM_QA_ALLOW_MIGRATIONS') === '1'
            && preg_match('/^test_uim_[a-z0-9_]{1,48}$/', (string) config('database.connections.mysql.database'))
            && config('database.connections.mysql.database') === env('UIM_QA_PHPUNIT_DB')
            && config('database.connections.mysql.database') === env('UIM_TEST_DISPOSABLE_DB')
            && env('UIM_QA_ALLOW_UAT_FIXTURES') === '1';

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || (! $unifiedBrowser && ! $unifiedBrowserWrite && ! $unifiedPhpunit && config('database.connections.mysql.database') !== 'chs_uim_test')
            || DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== config('database.connections.mysql.database')
            || DB::selectOne('SELECT DATABASE() AS name')->name !== config('database.connections.mysql.database')) {
            throw new LogicException('UAT fixtures may only seed the testing environment and an explicitly authorized QA schema.');
        }

        $password = config('uat.password');
        if (! is_string($password) || strlen($password) < 16) {
            throw new LogicException('Configure a private UAT_PASSWORD of at least 16 characters before seeding.');
        }

        $qaStoragePath = env('UIM_QA_UAT_STORAGE_PATH');
        $privateQaBrowser = $unifiedBrowser || $unifiedBrowserWrite;
        $expectedStoragePath = $unifiedPhpunit || $privateQaBrowser
            ? $qaStoragePath
            : base_path('storage/uat');
        $qaPhpunitStorageIsIsolated = $unifiedPhpunit
            && is_string($qaStoragePath)
            && str_starts_with(
                $qaStoragePath,
                rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'uim-qa-uat.'
            )
            && realpath($qaStoragePath) === $qaStoragePath;
        $qaBrowserStorageIsPrivate = $privateQaBrowser
            && is_string($qaStoragePath)
            && QaStoragePath::isPrivateChild(
                $qaStoragePath,
                (string) env('UIM_QA_SECRET_DIR'),
                $unifiedBrowser ? 'browser-storage' : 'browser-write-storage',
            );

        if (($unifiedPhpunit && ! $qaPhpunitStorageIsIsolated)
            || ($privateQaBrowser && ! $qaBrowserStorageIsPrivate)
            || storage_path() !== $expectedStoragePath
            || config('filesystems.disks.documents.driver') !== 'local'
            || config('filesystems.disks.documents.root') !== storage_path('app/private/documents')
            || (Storage::disk('documents')->getConfig()['driver'] ?? null) !== 'local'
            || rtrim(Storage::disk('documents')->path(''), DIRECTORY_SEPARATOR) !== storage_path('app/private/documents')) {
            throw new LogicException('UAT document fixtures require isolated local storage. Use php scripts/uat.php seed.');
        }

        DB::transaction(function () use ($password): void {
            FolderProvisioner::ensureAll();
            $cfimRoot = FolderAccess::committeeRoot('cfim');

            $users = [
                'cfim' => ['name' => 'UAT CFIM Member', 'email' => 'uat.cfim.member@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cfim', 'position' => 'CFIM Member']]],
                'chear' => ['name' => 'UAT CHEAR Member', 'email' => 'uat.chear.member@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'chear', 'position' => 'CHEAR Member']]],
                'cads' => ['name' => 'UAT CADS Member', 'email' => 'uat.cads.member@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cads', 'position' => 'Facilitating Officer']]],
                'multi' => ['name' => 'UAT Multi Committee Member', 'email' => 'uat.multi.committee@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [
                    ['committee_key' => 'cfim', 'position' => 'Auditor'],
                    ['committee_key' => 'chear', 'position' => 'Facilitating Officer'],
                    ['committee_key' => 'cads', 'position' => 'Project Head'],
                ]],
                'secretariat' => ['name' => 'UAT CADS Secretariat', 'email' => 'uat.cads.secretariat@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cads', 'position' => 'Secretary General / Facilitating Officer']]],
                'cfim_head' => ['name' => 'UAT CFIM Project Head', 'email' => 'uat.cfim.head@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cfim', 'position' => 'Project Head']]],
                'cfim_reviewer' => ['name' => 'UAT CFIM Reviewer', 'email' => 'uat.cfim.reviewer@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cfim', 'position' => 'Member']]],
                'cfim_officer' => ['name' => 'UAT CFIM Facilitating Officer', 'email' => 'uat.cfim.officer@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cfim', 'position' => 'Facilitating Officer']]],
                'chear_head' => ['name' => 'UAT CHEAR Project Head', 'email' => 'uat.chear.head@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'chear', 'position' => 'Project Head']]],
                'chear_reviewer' => ['name' => 'UAT CHEAR Reviewer', 'email' => 'uat.chear.reviewer@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'chear', 'position' => 'Member']]],
                'chear_officer' => ['name' => 'UAT CHEAR Facilitating Officer', 'email' => 'uat.chear.officer@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'chear', 'position' => 'Facilitating Officer']]],
                'cads_head' => ['name' => 'UAT CADS Project Head', 'email' => 'uat.cads.head@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cads', 'position' => 'Project Head']]],
                'cads_reviewer' => ['name' => 'UAT CADS Reviewer', 'email' => 'uat.cads.reviewer@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cads', 'position' => 'Member']]],
                'executive' => ['name' => 'UAT Higher Executive', 'email' => 'uat.higher.executive@example.test', 'role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_PRESIDENT, 'assignments' => []],
                'vp_internal' => ['name' => 'UAT VP Internal', 'email' => 'uat.vp.internal@example.test', 'role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_INTERNAL, 'assignments' => []],
                'vp_external' => ['name' => 'UAT VP External', 'email' => 'uat.vp.external@example.test', 'role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_EXECUTIVE, 'admin_position' => User::ADMIN_POSITION_VP_EXTERNAL, 'assignments' => []],
                'adviser' => ['name' => 'UAT Adviser', 'email' => 'uat.adviser@example.test', 'role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER, 'admin_position' => null, 'assignments' => []],
                'unassigned' => ['name' => 'UAT Unassigned User', 'email' => 'uat.unassigned@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => []],
            ];

            $accounts = [];
            foreach ($users as $key => $definition) {
                $user = User::updateOrCreate(
                    ['email' => $definition['email']],
                    [
                        'name' => $definition['name'],
                        'password' => Hash::make($password),
                        'role' => $definition['role'],
                        'admin_role' => $definition['admin_role'] ?? null,
                        'admin_position' => $definition['admin_position'] ?? null,
                        'committee_key' => $definition['assignments'][0]['committee_key'] ?? null,
                        'position' => $definition['assignments'][0]['position'] ?? null,
                    ],
                );
                UserCommitteeAssignment::where('user_id', $user->id)->update(['active' => false]);
                foreach ($definition['assignments'] as $assignment) {
                    UserCommitteeAssignment::updateOrCreate(
                        ['user_id' => $user->id, 'committee_key' => $assignment['committee_key'], 'position' => $assignment['position']],
                        ['active' => true, 'expires_at' => null],
                    );
                }
                $accounts[$key] = $user;
            }

            $content = "Fictional UAT CFIM budget document. No real council data.\n";
            if (! Storage::disk('documents')->put('uat/uat-cfim-budget.txt', $content)) {
                throw new LogicException('Unable to write the fictional UAT document fixture.');
            }
            $document = Document::withTrashed()->updateOrCreate(
                ['hash' => hash('sha256', 'uat-cfim-document')],
                [
                    'committee_key' => 'cfim',
                    'folder_id' => $cfimRoot?->id,
                    'uploaded_by' => $accounts['executive']->id,
                    'title' => 'UAT CFIM Budget Document',
                    'description' => 'Fictional document used for UAT visibility and sharing checks.',
                    'original_name' => 'uat-cfim-budget.txt',
                    'stored_path' => 'uat/uat-cfim-budget.txt',
                    'mime_type' => 'text/plain',
                    'size' => strlen($content),
                    'restricted' => false,
                    // The fixture carries shares, so it is approved: only
                    // approved documents may be shared (workflow rule).
                    'status' => DocumentStatus::Approved->value,
                    'deleted_at' => null,
                ],
            );

            DocumentShare::updateOrCreate(
                ['document_id' => $document->id, 'committee_key' => 'chear'],
                ['shared_by' => $accounts['executive']->id, 'note' => 'UAT active share', 'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => null],
            );

            foreach ([
                'cfim' => ['head' => 'cfim_head', 'officer' => 'cfim_officer'],
                'chear' => ['head' => 'chear_head', 'officer' => 'chear_officer'],
                'cads' => ['head' => 'cads_head', 'officer' => 'cads'],
            ] as $committeeKey => $authorityAccounts) {
                CommitteeWorkflowAuthority::updateOrCreate(
                    ['committee_key' => $committeeKey, 'stage' => CommitteeWorkflowAuthority::STAGE_REVIEW, 'user_id' => $accounts[$authorityAccounts['head']]->id],
                    ['active' => true],
                );
                CommitteeWorkflowAuthority::updateOrCreate(
                    ['committee_key' => $committeeKey, 'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL, 'user_id' => $accounts[$authorityAccounts['officer']]->id],
                    ['active' => true],
                );
            }
            CommitteeWorkflowAuthority::updateOrCreate(
                ['committee_key' => 'cads', 'stage' => CommitteeWorkflowAuthority::STAGE_REVIEW, 'user_id' => $accounts['multi']->id],
                ['active' => true],
            );
            DocumentShare::updateOrCreate(
                ['document_id' => $document->id, 'recipient_user_id' => $accounts['executive']->id],
                ['committee_key' => null, 'shared_by' => $accounts['adviser']->id, 'note' => 'UAT direct executive share', 'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => null],
            );

            $committeeRequest = CommitteeRequest::updateOrCreate(
                ['submission_key' => '00000000-0000-4000-8000-000000000001'],
                [
                    'committee_key' => 'cads',
                    'kind' => CommitteeRequest::KIND_TRACKING,
                    'created_by' => $accounts['cfim']->id,
                    'assigned_to' => $accounts['executive']->id,
                    'workflow_stage' => CommitteeRequest::STAGE_APPROVAL,
                    'reviewed_by' => $accounts['multi']->id,
                    'reviewed_at' => now(),
                    'review_note' => 'UAT fixture review completed.',
                    'approval_assignee_id' => $accounts['cads']->id,
                    'approval_assignment_id' => UserCommitteeAssignment::query()
                        ->where('user_id', $accounts['cads']->id)
                        ->where('committee_key', 'cads')
                        ->where('active', true)
                        ->firstOrFail()
                        ->id,
                    'approval_position_snapshot' => 'Facilitating Officer',
                    'approval_assigned_at' => now(),
                    'subject' => 'UAT document tracking request',
                    'payload' => ['requesting_officer' => $accounts['cfim']->name, 'document_type' => 'Memo', 'document_link' => 'https://example.test/uat-document', 'project_title' => 'UAT workflow', 'position_category' => 'Student organization', 'specified_position' => 'Officer', 'finalization_status' => 'Draft'],
                    'status' => CommitteeRequest::STATUS_PENDING,
                    'decided_by' => null,
                    'decided_at' => null,
                    'response_note' => null,
                    'secretariat_remarks' => null,
                    'completed_at' => null,
                    'resolution_notes' => null,
                ],
            );
            // Reconcile only this deterministic UAT record. A previous browser run may
            // have advanced it; restoring its fixture state makes repeated preparation
            // safe without truncating the schema or touching unrelated requests.
            CommitteeRequestActivity::where('committee_request_id', $committeeRequest->id)->delete();
            CommitteeRequestActivity::firstOrCreate([
                'committee_request_id' => $committeeRequest->id,
                'action' => CommitteeRequest::ACTION_SUBMITTED,
            ], ['user_id' => $accounts['cfim']->id, 'meta' => ['source' => 'uat-fixture']]);

            foreach (['executive', 'vp_internal', 'vp_external'] as $index => $key) {
                $assignedRequest = $committeeRequest;
                if ($key !== 'executive') {
                    $assignedRequest = CommitteeRequest::updateOrCreate(
                        ['submission_key' => sprintf('00000000-0000-4000-8000-%012d', $index + 1)],
                        [
                            'committee_key' => 'cads',
                            'kind' => CommitteeRequest::KIND_TRACKING,
                            'created_by' => $accounts['cfim']->id,
                            'assigned_to' => $accounts[$key]->id,
                            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
                            'subject' => 'UAT '.$accounts[$key]->administrativeTitle().' assigned request',
                            'payload' => $committeeRequest->payload,
                            'status' => CommitteeRequest::STATUS_PENDING,
                            'decided_by' => null,
                            'decided_at' => null,
                            'response_note' => null,
                            'completed_at' => null,
                            'resolution_notes' => null,
                        ],
                    );
                    CommitteeRequestActivity::where('committee_request_id', $assignedRequest->id)->delete();
                    CommitteeRequestActivity::firstOrCreate([
                        'committee_request_id' => $assignedRequest->id,
                        'action' => CommitteeRequest::ACTION_SUBMITTED,
                    ], ['user_id' => $accounts['cfim']->id, 'meta' => ['source' => 'uat-fixture']]);
                }
                if (! $accounts[$key]->notifications()->where('data->committee_request_id', $assignedRequest->id)->exists()) {
                    $accounts[$key]->notify(new CommitteeRequestUpdated($assignedRequest->id, $assignedRequest->subject, 'assigned', 'Fictional UAT fixture.'));
                }
            }
        });
    }
}
