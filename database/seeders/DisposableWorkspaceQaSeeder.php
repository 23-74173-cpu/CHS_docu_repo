<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Models\DocumentStatusHistory;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\FolderGrant;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\FolderAccess;
use App\Services\FolderProvisioner;
use App\Services\FolderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use LogicException;

class DisposableWorkspaceQaSeeder extends Seeder
{
    private const DATABASE = 'test_uim_workspace_phase1_20261030';

    private const EMAIL_PREFIX = 'uim.phase1.qa.';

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
            throw new LogicException('QA document fixture storage must resolve to the current worktree private documents disk.');
        }

        DB::transaction(function () use ($password): void {
            FolderProvisioner::ensureAll();

            $member = $this->account('member', [
                'name' => 'UIM Phase 1 QA Member CFIM',
                'email' => 'uim.phase1.qa.cfim.member@example.test',
                'role' => User::ROLE_MEMBER,
                'committee_key' => 'cfim',
                'position' => 'Member',
                'admin_role' => null,
                'admin_position' => null,
            ], $password);
            $otherMember = $this->account('member-chear', [
                'name' => 'UIM Phase 1 QA Member CHEAR',
                'email' => 'uim.phase1.qa.chear.member@example.test',
                'role' => User::ROLE_MEMBER,
                'committee_key' => 'chear',
                'position' => 'Member',
                'admin_role' => null,
                'admin_position' => null,
            ], $password);
            $admin = $this->account('admin', [
                'name' => 'UIM Phase 1 QA Administrator',
                'email' => 'uim.phase1.qa.admin@example.test',
                'role' => User::ROLE_ADMIN,
                'committee_key' => null,
                'position' => null,
                'admin_role' => User::ADMIN_ROLE_ADVISER,
                'admin_position' => null,
            ], $password);

            foreach ([[$member, 'cfim'], [$otherMember, 'chear']] as [$user, $committee]) {
                UserCommitteeAssignment::updateOrCreate(
                    ['user_id' => $user->id, 'committee_key' => $committee, 'position' => 'Member'],
                    ['active' => true, 'expires_at' => null],
                );
            }
            $personalRoot = FolderService::personalRootFor($member);
            $cfimRoot = FolderAccess::committeeRoot('cfim');
            $chearRoot = FolderAccess::committeeRoot('chear');
            $sharedRoot = Folder::query()->where('scope', Folder::SCOPE_SHARED)->whereNull('parent_id')->firstOrFail();
            FolderGrant::updateOrCreate(
                ['folder_id' => $sharedRoot->id, 'user_id' => null, 'committee_key' => 'cfim'],
                ['can_view' => true, 'can_manage' => false, 'expires_at' => null, 'granted_by' => $admin->id],
            );
            $nested = Folder::query()->firstOrCreate(
                ['scope' => Folder::SCOPE_COMMITTEE, 'committee_key' => 'cfim', 'parent_id' => $cfimRoot->id, 'name_normalized' => FolderProvisioner::normalizeName('QA Nested Folder')],
                ['root_owner_key' => 0, 'name' => 'QA Nested Folder', 'depth' => 1, 'created_by' => $admin->id],
            );
            $empty = Folder::query()->firstOrCreate(
                ['scope' => Folder::SCOPE_COMMITTEE, 'committee_key' => 'cfim', 'parent_id' => $cfimRoot->id, 'name_normalized' => FolderProvisioner::normalizeName('QA Empty Folder')],
                ['root_owner_key' => 0, 'name' => 'QA Empty Folder', 'depth' => 1, 'created_by' => $admin->id],
            );

            $fixtures = [
                ['key' => 'draft', 'title' => 'QA Draft CFIM Schedule', 'committee' => 'cfim', 'folder' => $cfimRoot, 'status' => DocumentStatus::Draft->value, 'content' => "Synthetic draft QA document.\n"],
                ['key' => 'approved', 'title' => 'QA Approved CFIM Budget', 'committee' => 'cfim', 'folder' => $nested, 'status' => DocumentStatus::Approved->value, 'content' => "Synthetic approved QA document.\n"],
                ['key' => 'pending', 'title' => 'QA Pending CFIM Minutes', 'committee' => 'cfim', 'folder' => $cfimRoot, 'status' => DocumentStatus::PendingReview->value, 'content' => "Synthetic pending QA document.\n"],
                ['key' => 'chear', 'title' => 'QA CHEAR Committee Record', 'committee' => 'chear', 'folder' => $chearRoot, 'status' => DocumentStatus::Approved->value, 'content' => "Synthetic CHEAR QA document.\n"],
                ['key' => 'chear-private', 'title' => 'QA CHEAR Private Record', 'committee' => 'chear', 'folder' => $chearRoot, 'status' => DocumentStatus::Approved->value, 'content' => "Synthetic private CHEAR QA document.\n"],
            ];

            foreach ($fixtures as $fixture) {
                $this->document($fixture, $member, $admin);
            }

            $this->shareExistingFixture('QA CHEAR Committee Record', $admin, 'cfim');
            $this->shareExistingFixture('QA Approved CFIM Budget', $admin, 'chear');
        });
    }

    private function assertApprovedTarget(): void
    {
        if (getenv('UIM_ALLOW_DISPOSABLE_QA_SEED') !== '1') {
            throw new LogicException('Require explicit disposable QA seed authorization with UIM_ALLOW_DISPOSABLE_QA_SEED=1.');
        }

        if (! preg_match('/^test_uim_[a-z0-9_]{1,48}$/', (string) getenv('UIM_TEST_DISPOSABLE_DB'))
            || in_array(getenv('UIM_TEST_DISPOSABLE_DB'), ['chs_uim', 'chs_uim_test'], true)) {
            throw new LogicException('UIM_TEST_DISPOSABLE_DB must be a permitted disposable schema.');
        }

        if (getenv('UIM_TEST_DISPOSABLE_DB') !== self::DATABASE
            || getenv('DB_CONNECTION') !== 'mysql'
            || getenv('DB_HOST') !== '127.0.0.1'
            || getenv('DB_PORT') !== '3311'
            || getenv('DB_DATABASE') !== self::DATABASE
            || getenv('DB_USERNAME') !== 'uim_verify'
            || getenv('DB_URL') !== false && getenv('DB_URL') !== '') {
            throw new LogicException('QA seeder requires the exact approved disposable schema and explicit MySQL connection settings.');
        }

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.host') !== '127.0.0.1'
            || (string) config('database.connections.mysql.port') !== '3311'
            || config('database.connections.mysql.database') !== self::DATABASE
            || config('database.connections.mysql.username') !== 'uim_verify'
            || config('database.connections.mysql.url')) {
            throw new LogicException('Laravel resolved a database target other than the approved disposable QA target.');
        }

        $identity = DB::selectOne('SELECT DATABASE() AS schema_name, CURRENT_USER() AS account, VERSION() AS version');
        if ($identity->schema_name !== self::DATABASE
            || $identity->account !== 'uim_verify@%'
            || ! str_starts_with($identity->version, '8.0.')) {
            throw new LogicException('Live MySQL identity does not match the approved disposable QA target.');
        }

        $protectedSchemas = DB::selectOne(
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME IN (?, ?)',
            ['chs_uim', 'chs_uim_test'],
        );
        if ((int) $protectedSchemas->total !== 0) {
            throw new LogicException('Refusing to seed because this MySQL instance also contains a protected schema.');
        }

        foreach ([
            'users', 'documents', 'document_versions', 'document_shares', 'document_status_histories',
            'user_committee_assignments', 'folders', 'folder_placements', 'migrations',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new LogicException('Required migrated table is missing: '.$table);
            }
        }

        $migrationCount = DB::table('migrations')->count();
        if ($migrationCount !== 51) {
            throw new LogicException('Refusing to seed: disposable schema migration state differs from the verified Phase 1 baseline.');
        }

        $folders = DB::selectOne('SELECT COUNT(*) AS total FROM folders');
        if ((int) $folders->total < 11) {
            throw new LogicException('Refusing to seed: expected existing folder roots are missing.');
        }
    }

    /** @param array<string, mixed> $attributes */
    private function account(string $key, array $attributes, string $password): User
    {
        $email = $attributes['email'];
        $user = User::query()->firstOrNew(['email' => $email]);
        if ($user->exists && ($user->role !== $attributes['role']
            || $user->name !== $attributes['name']
            || ! str_starts_with($user->email, self::EMAIL_PREFIX))) {
            throw new LogicException('QA account email is already owned by a non-QA account.');
        }
        $user->fill([...$attributes, 'password' => Hash::make($password), 'email_verified_at' => now()]);
        $user->save();

        return $user->refresh();
    }

    /** @param array{key:string,title:string,committee:string,folder:Folder,status:string,content:string} $fixture */
    private function document(array $fixture, User $member, User $admin): void
    {
        $title = $fixture['title'];
        $storedPath = 'qa-phase1/'.$fixture['key'].'.txt';
        $content = $fixture['content'];
        if (! Storage::disk('documents')->put($storedPath, $content)) {
            throw new LogicException('Failed to write synthetic QA document fixture.');
        }
        $hash = hash('sha256', $content);
        $document = Document::withTrashed()->updateOrCreate(
            ['hash' => $hash],
            [
                'committee_key' => $fixture['committee'],
                'folder_id' => $fixture['folder']->id,
                'uploaded_by' => $member->id,
                'title' => $title,
                'description' => 'Synthetic Documents Workspace browser fixture.',
                'original_name' => $fixture['key'].'.txt',
                'stored_path' => $storedPath,
                'mime_type' => 'text/plain',
                'size' => strlen($content),
                'restricted' => false,
                'status' => $fixture['status'],
                'deleted_at' => null,
            ],
        );

        DocumentVersion::updateOrCreate(
            ['document_id' => $document->id, 'version_number' => 1],
            [
                'original_name' => $fixture['key'].'.txt', 'stored_path' => $storedPath,
                'mime_type' => 'text/plain', 'size' => strlen($content), 'hash' => $hash,
                'uploaded_by' => $member->id, 'revision_note' => 'Initial synthetic QA fixture.',
                'approved_at' => $fixture['status'] === DocumentStatus::Approved->value ? now() : null,
                'approved_by' => $fixture['status'] === DocumentStatus::Approved->value ? $admin->id : null,
            ],
        );

        DocumentActivity::firstOrCreate(
            ['document_id' => $document->id, 'action' => DocumentActivity::UPLOADED],
            ['user_id' => $member->id, 'meta' => ['source' => 'uim-phase1-qa-20261031']],
        );
        DocumentStatusHistory::firstOrCreate(
            ['document_id' => $document->id, 'to_status' => $fixture['status']],
            ['from_status' => null, 'actor_id' => $member->id, 'feedback' => 'Synthetic QA fixture status.', 'is_override' => false],
        );
    }

    private function shareExistingFixture(string $title, User $admin, string $committee): void
    {
        $document = Document::query()->where('title', $title)->firstOrFail();
        if (! $document->isApproved()) {
            throw new LogicException('Only the approved synthetic fixture can receive a committee share.');
        }

        DocumentShare::updateOrCreate(
            ['document_id' => $document->id, 'committee_key' => $committee],
            [
                'shared_by' => $admin->id, 'note' => 'Synthetic QA visibility fixture.',
                'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => null,
            ],
        );
    }
}
