<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\DocumentStatusHistory;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Models\UserPinnedFolder;
use App\Services\FolderAccess;
use App\Services\FolderProvisioner;
use App\Services\FolderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;

class Phase2WorkspaceQaSeeder extends Seeder
{
    private const DATABASE = 'test_uim_workspace_phase2_20261031';

    public function run(): void
    {
        $this->assertApprovedTarget();
        $password = config('uim.qa_seed_password');
        if (! is_string($password) || strlen($password) < 24) {
            throw new LogicException('Set private UIM_QA_SEED_PASSWORD (at least 24 characters) for this process.');
        }
        $storageRoot = storage_path('app/private/documents');
        if (config('filesystems.disks.documents.driver') !== 'local'
            || rtrim(Storage::disk('documents')->path(''), DIRECTORY_SEPARATOR) !== $storageRoot) {
            throw new LogicException('Phase 2 QA storage must use this worktree private documents disk.');
        }

        DB::transaction(function () use ($password): void {
            FolderProvisioner::ensureAll();
            $cfim = $this->account('cfim.member', 'CFIM Workspace Member', User::ROLE_MEMBER, 'cfim', $password);
            $chear = $this->account('chear.member', 'CHEAR Workspace Member', User::ROLE_MEMBER, 'chear', $password);
            $admin = $this->account('admin', 'Workspace Adviser Administrator', User::ROLE_ADMIN, null, $password);
            foreach ([[$cfim, 'cfim'], [$chear, 'chear']] as [$user, $committee]) {
                UserCommitteeAssignment::updateOrCreate(
                    ['user_id' => $user->id, 'committee_key' => $committee, 'position' => 'Member'],
                    ['active' => true, 'expires_at' => null],
                );
            }

            $cfimRoot = FolderAccess::committeeRoot('cfim');
            $chearRoot = FolderAccess::committeeRoot('chear');
            $personalRoot = FolderService::personalRootFor($cfim);
            $nested = Folder::query()->firstOrCreate(
                ['scope' => Folder::SCOPE_COMMITTEE, 'committee_key' => 'cfim', 'parent_id' => $cfimRoot->id,
                    'name_normalized' => FolderProvisioner::normalizeName('Phase 2 Nested')],
                ['root_owner_key' => 0, 'name' => 'Phase 2 Nested', 'depth' => 1, 'created_by' => $admin->id],
            );
            $destination = Folder::query()->firstOrCreate(
                ['scope' => Folder::SCOPE_COMMITTEE, 'committee_key' => 'cfim', 'parent_id' => $cfimRoot->id,
                    'name_normalized' => FolderProvisioner::normalizeName('Phase 2 Move Destination')],
                ['root_owner_key' => 0, 'name' => 'Phase 2 Move Destination', 'depth' => 1, 'created_by' => $admin->id],
            );
            $homeNested = Folder::query()->firstOrCreate(
                ['scope' => Folder::SCOPE_PERSONAL, 'root_owner_key' => $cfim->id, 'parent_id' => $personalRoot->id,
                    'name_normalized' => FolderProvisioner::normalizeName('Phase 2 Home Nested')],
                ['owner_id' => $cfim->id, 'name' => 'Phase 2 Home Nested', 'depth' => 1, 'created_by' => $cfim->id],
            );

            $fixtures = [
                ['slug' => 'draft', 'title' => 'Phase 2 Synthetic Draft', 'committee' => 'cfim', 'folder' => $cfimRoot, 'status' => DocumentStatus::Draft->value, 'ext' => 'txt', 'mime' => 'text/plain'],
                ['slug' => 'approved', 'title' => 'Phase 2 Synthetic Approved', 'committee' => 'cfim', 'folder' => $nested, 'status' => DocumentStatus::Approved->value, 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ['slug' => 'pending', 'title' => 'Phase 2 Synthetic Pending', 'committee' => 'cfim', 'folder' => $cfimRoot, 'status' => DocumentStatus::PendingReview->value, 'ext' => 'csv', 'mime' => 'text/csv'],
                ['slug' => 'chear-approved', 'title' => 'Phase 2 CHEAR Synthetic Record', 'committee' => 'chear', 'folder' => $chearRoot, 'status' => DocumentStatus::Approved->value, 'ext' => 'txt', 'mime' => 'text/plain'],
                ['slug' => 'move-file', 'title' => 'Phase 2 Move File Fixture', 'committee' => 'cfim', 'folder' => $cfimRoot, 'status' => DocumentStatus::Draft->value, 'ext' => 'txt', 'mime' => 'text/plain'],
            ];
            foreach ($fixtures as $fixture) {
                $this->document($fixture, $fixture['committee'] === 'chear' ? $chear : $cfim, $admin);
            }

            $shareDoc = Document::query()->where('title', 'Phase 2 Synthetic Approved')->firstOrFail();
            DocumentShare::updateOrCreate(
                ['document_id' => $shareDoc->id, 'committee_key' => 'cfim'],
                ['shared_by' => $admin->id, 'note' => 'Synthetic Phase 2 QA share.', 'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => null],
            );
            UserPinnedFolder::query()->firstOrCreate(['user_id' => $cfim->id, 'folder_id' => $nested->id]);
            UserPinnedFolder::query()->firstOrCreate(['user_id' => $cfim->id, 'folder_id' => $homeNested->id]);
            // Movement targets are identifiable by their synthetic QA names.
        });
    }

    private function assertApprovedTarget(): void
    {
        if (getenv('UIM_ALLOW_PHASE2_SEED') !== '1'
            || getenv('UIM_ALLOW_PHASE2_QA') !== '1'
            || getenv('UIM_TEST_DISPOSABLE_DB') !== self::DATABASE
            || getenv('DB_CONNECTION') !== 'mysql'
            || getenv('DB_HOST') !== '127.0.0.1'
            || getenv('DB_PORT') !== '3312'
            || getenv('DB_DATABASE') !== self::DATABASE
            || getenv('DB_USERNAME') !== 'uim_phase2_qa'
            || getenv('DB_URL') !== ''
            || getenv('DB_SOCKET') !== '') {
            throw new LogicException('Phase 2 QA seeder requires exact explicit target and seed authorization.');
        }

        if (! app()->environment('testing') || config('database.default') !== 'mysql'
            || config('database.connections.mysql.host') !== '127.0.0.1'
            || (string) config('database.connections.mysql.port') !== '3312'
            || config('database.connections.mysql.database') !== self::DATABASE
            || config('database.connections.mysql.username') !== 'uim_phase2_qa'
            || config('database.connections.mysql.url')
            || config('database.connections.mysql.unix_socket') !== '') {
            throw new LogicException('Laravel resolved database config is not the authorized Phase 2 target.');
        }

        $identity = DB::selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, VERSION() AS version, @@server_uuid AS server_uuid');
        $schemas = DB::select('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME NOT IN (?, ?, ?, ?)', ['information_schema', 'mysql', 'performance_schema', 'sys']);
        if ($identity->schema_name !== self::DATABASE || $identity->account !== 'uim_phase2_qa@%'
            || $identity->version !== '8.0.45' || $identity->server_uuid !== getenv('UIM_PHASE2_SERVER_UUID')
            || array_map(fn ($schema) => $schema->SCHEMA_NAME, $schemas) !== [self::DATABASE]) {
            throw new LogicException('Live MySQL server or schema inventory did not match the dedicated Phase 2 target.');
        }

        foreach (['users', 'documents', 'document_versions', 'document_shares', 'document_status_histories', 'user_committee_assignments', 'folders', 'user_pinned_folders', 'migrations'] as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                throw new LogicException('Required migrated table is missing: '.$table);
            }
        }
        // Movement fixture identity is persisted in the synthetic folder names
        // and can be found by the browser test without adding QA-only tables.
    }

    private function account(string $key, string $name, string $role, ?string $committee, string $password): User
    {
        $email = 'uim.phase2.qa.'.$key.'@example.test';
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'role' => $role, 'committee_key' => $committee,
            'position' => $committee ? 'Member' : null,
            'admin_role' => $role === User::ROLE_ADMIN ? User::ADMIN_ROLE_ADVISER : null,
            'admin_position' => null, 'password' => Hash::make($password), 'email_verified_at' => now()]);
        $user->save();

        return $user->refresh();
    }

    /** @param array{slug:string,title:string,committee:string,folder:Folder,status:string,ext:string,mime:string} $fixture */
    private function document(array $fixture, User $member, User $admin): void
    {
        $content = "Synthetic Phase 2 QA fixture: {$fixture['slug']}\n";
        $path = 'phase2-qa/'.$fixture['slug'].'.'.$fixture['ext'];
        if (! Storage::disk('documents')->put($path, $content)) {
            throw new LogicException('Could not create synthetic private document fixture.');
        }
        $hash = hash('sha256', $content);
        $document = Document::withTrashed()->updateOrCreate(['hash' => $hash], [
            'committee_key' => $fixture['committee'], 'folder_id' => $fixture['folder']->id,
            'uploaded_by' => $member->id, 'title' => $fixture['title'],
            'description' => 'Synthetic Phase 2 workspace fixture.',
            'original_name' => basename($path), 'stored_path' => $path,
            'mime_type' => $fixture['mime'], 'size' => strlen($content),
            'restricted' => false, 'status' => $fixture['status'], 'deleted_at' => null,
        ]);
        DocumentVersion::updateOrCreate(['document_id' => $document->id, 'version_number' => 1], [
            'original_name' => basename($path), 'stored_path' => $path,
            'mime_type' => $fixture['mime'], 'size' => strlen($content), 'hash' => $hash,
            'uploaded_by' => $member->id, 'revision_note' => 'Initial synthetic Phase 2 fixture.',
            'approved_at' => $fixture['status'] === DocumentStatus::Approved->value ? now() : null,
            'approved_by' => $fixture['status'] === DocumentStatus::Approved->value ? $admin->id : null,
        ]);
        DocumentActivity::firstOrCreate(['document_id' => $document->id, 'action' => DocumentActivity::UPLOADED],
            ['user_id' => $member->id, 'meta' => ['source' => 'uim-phase2-qa']]);
        DocumentStatusHistory::firstOrCreate(['document_id' => $document->id, 'to_status' => $fixture['status']],
            ['from_status' => null, 'actor_id' => $member->id, 'feedback' => 'Synthetic Phase 2 fixture.', 'is_override' => false]);
    }
}
