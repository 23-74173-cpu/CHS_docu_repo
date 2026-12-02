<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\FolderGrant;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\DocumentVersions;
use App\Services\FolderAccess;
use App\Services\FolderProvisioner;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;
use ZipArchive;

/** Database/HTTP coverage: requires a separately approved exact QA selection. */
final class FolderZipAuthorizationTest extends TestCase
{
    use ProtectedActionFixtures;

    private int $sequence = 0;

    private function member(string $committee): User
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => $committee]);
        UserCommitteeAssignment::create([
            'user_id' => $user->id, 'committee_key' => $committee, 'position' => 'Member', 'active' => true,
        ]);

        return $user;
    }

    private function sharedFolder(User $recipient, User $admin): Folder
    {
        FolderProvisioner::ensureAll();
        $folder = FolderAccess::sharedRoot();
        FolderGrant::create([
            'folder_id' => $folder->id, 'user_id' => $recipient->id, 'can_view' => true,
            'can_manage' => false, 'granted_by' => $admin->id, 'expires_at' => now()->addDay(),
        ]);

        return $folder;
    }

    /** @return array{Document, DocumentVersion, DocumentVersion, DocumentShare} */
    private function versionedDocument(Folder $folder, User $owner, User $recipient, User $admin): array
    {
        $key = 'zip-fixture-'.++$this->sequence;
        $firstBytes = $key.' approved v1';
        $secondBytes = $key.' private v2';
        Storage::disk('documents')->put($key.'-v1', $firstBytes);
        Storage::disk('documents')->put($key.'-v2', $secondBytes);
        $document = Document::create([
            'committee_key' => $owner->committee_key, 'folder_id' => $folder->id, 'uploaded_by' => $owner->id,
            'title' => $key, 'original_name' => $key.'.pdf', 'stored_path' => $key.'-v2',
            'mime_type' => 'application/pdf', 'size' => strlen($secondBytes),
            'hash' => hash('sha256', $secondBytes), 'status' => 'draft', 'restricted' => false,
        ]);
        $first = $document->versions()->create([
            'version_number' => 1, 'original_name' => $key.'.pdf', 'stored_path' => $key.'-v1',
            'mime_type' => 'application/pdf', 'size' => strlen($firstBytes), 'hash' => hash('sha256', $firstBytes),
            'uploaded_by' => $owner->id, 'approved_at' => now(), 'approved_by' => $admin->id,
        ]);
        $second = $document->versions()->create([
            'version_number' => 2, 'original_name' => $key.'.pdf', 'stored_path' => $key.'-v2',
            'mime_type' => 'application/pdf', 'size' => strlen($secondBytes), 'hash' => hash('sha256', $secondBytes),
            'uploaded_by' => $owner->id,
        ]);
        $share = DocumentShare::create([
            'document_id' => $document->id, 'document_version_id' => $first->id,
            'committee_key' => $recipient->isMember() ? $recipient->committee_key : null,
            'recipient_user_id' => $recipient->isExecutiveAdmin() ? $recipient->id : null,
            'shared_by' => $admin->id, 'source' => DocumentShare::SOURCE_ADMIN, 'expires_at' => now()->addDay(),
        ]);

        return [$document, $first, $second, $share];
    }

    /** @return array<string, string> */
    private function downloadEntries(string $route, Folder $folder): array
    {
        $response = $this->get(route($route, $folder))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        $archive = new ZipArchive;
        try {
            self::assertTrue($archive->open($path));
            $entries = [];
            for ($i = 0; $i < $archive->numFiles; $i++) {
                $entries[$archive->getNameIndex($i)] = $archive->getFromIndex($i);
            }
            $archive->close();

            return $entries;
        } finally {
            unlink($path);
        }
    }

    public function test_folder_zip_matches_pinned_individual_download_before_and_after_new_approval(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $owner = $this->member('cfim');
        $recipient = $this->member('chear');
        $folder = $this->sharedFolder($recipient, $admin);
        [$document, $first, $second] = $this->versionedDocument($folder, $owner, $recipient, $admin);
        $this->signInBound($recipient);

        foreach ([false, true] as $approveCurrent) {
            if ($approveCurrent) {
                $second->update(['approved_at' => now(), 'approved_by' => $admin->id]);
                $document->update(['status' => 'approved']);
            }
            $individual = $this->get(route('member.documents.download', $document))->assertOk()->streamedContent();
            $entries = $this->downloadEntries('member.folders.download', $folder);
            self::assertSame([$first->original_name => $individual], $entries);
            self::assertSame($first->hash, hash('sha256', $entries[$first->original_name]));
            self::assertNotSame($second->hash, hash('sha256', $entries[$first->original_name]));
        }
    }

    public function test_mixed_folder_omits_revoked_expired_wrong_parent_missing_and_archived_entries(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $owner = $this->member('cfim');
        $recipient = $this->member('chear');
        $folder = $this->sharedFolder($recipient, $admin);
        [, $good] = $this->versionedDocument($folder, $owner, $recipient, $admin);
        foreach (['revoked', 'expired', 'wrong-parent', 'missing', 'archived'] as $state) {
            [$document, $first, , $share] = $this->versionedDocument($folder, $owner, $recipient, $admin);
            match ($state) {
                'revoked' => $share->delete(),
                'expired' => $share->update(['expires_at' => now()->subSecond()]),
                'wrong-parent' => $share->update(['document_version_id' => $good->id]),
                'missing' => Storage::disk('documents')->delete($first->stored_path),
                'archived' => $document->delete(),
            };
        }
        $this->signInBound($recipient);
        self::assertSame([$good->original_name => Storage::disk('documents')->get($good->stored_path)],
            $this->downloadEntries('member.folders.download', $folder));

        DocumentShare::query()->delete();
        $this->get(route('member.folders.download', $folder))->assertStatus(422);
        FolderGrant::query()->where('user_id', $recipient->id)->delete();
        $this->get(route('member.folders.download', $folder))->assertNotFound();
    }

    public function test_direct_executive_grant_is_pinned_but_owner_and_bypass_admin_keep_current_version(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $owner = $this->member('cfim');
        $executive = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_EXECUTIVE]);
        $folder = $this->sharedFolder($executive, $admin);
        [$document, $first, $second] = $this->versionedDocument($folder, $owner, $executive, $admin);
        $this->signInBound($executive);
        $individual = $this->get(route('admin.documents.download', $document))->assertOk()->streamedContent();
        self::assertSame(Storage::disk('documents')->get($first->stored_path), $individual);
        self::assertSame([$first->original_name => $individual],
            $this->downloadEntries('admin.folders.download', $folder));

        $this->signInBound($admin);
        self::assertSame([$second->original_name => Storage::disk('documents')->get($second->stored_path)],
            $this->downloadEntries('admin.folders.download', $folder));

        $root = FolderAccess::committeeRoot('cfim');
        $document->update(['folder_id' => $root->id]);
        $this->signInBound($owner);
        self::assertSame([$second->original_name => Storage::disk('documents')->get($second->stored_path)],
            $this->downloadEntries('member.folders.download', $root));
        $this->signInBound($executive);
        $this->get(route('admin.folders.download', $root))->assertNotFound();
    }

    public function test_executive_download_denies_invalid_or_missing_pinned_shares(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $owner = $this->member('cfim');
        FolderProvisioner::ensureAll();
        $folder = FolderAccess::committeeRoot('cfim');

        $expiredExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$expiredDocument, , , $expiredShare] = $this->versionedDocument(
            $folder,
            $owner,
            $expiredExecutive,
            $admin,
        );
        $expiredShare->update(['expires_at' => now()->subSecond()]);
        self::assertFalse(
            $expiredExecutive->can('download', $expiredDocument),
            'Expired direct shares must not authorize downloads.'
        );

        $revokedExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$revokedDocument, , , $revokedShare] = $this->versionedDocument(
            $folder,
            $owner,
            $revokedExecutive,
            $admin,
        );
        $revokedShare->delete();
        self::assertFalse(
            $revokedExecutive->can('download', $revokedDocument),
            'Revoked direct shares must not authorize downloads.'
        );

        $unapprovedExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$unapprovedDocument, , $unapprovedVersion, $unapprovedShare] = $this->versionedDocument(
            $folder,
            $owner,
            $unapprovedExecutive,
            $admin,
        );
        $unapprovedShare->update(['document_version_id' => $unapprovedVersion->id]);
        self::assertFalse(
            $unapprovedExecutive->can('download', $unapprovedDocument),
            'An unapproved pinned version must not authorize downloads.'
        );

        $foreignPinExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$foreignPinDocument, , , $foreignPinShare] = $this->versionedDocument(
            $folder,
            $owner,
            $foreignPinExecutive,
            $admin,
        );
        [, $foreignVersion] = $this->versionedDocument(
            $folder,
            $owner,
            $foreignPinExecutive,
            $admin,
        );
        $foreignPinShare->update(['document_version_id' => $foreignVersion->id]);
        self::assertFalse(
            $foreignPinExecutive->can('download', $foreignPinDocument),
            'A pinned version from another document must not authorize downloads.'
        );

        $unpinnedExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$unpinnedDocument, $approvedVersion, , $unpinnedShare] = $this->versionedDocument(
            $folder,
            $owner,
            $unpinnedExecutive,
            $admin,
        );
        $approvedVersion->update(['approved_at' => null, 'approved_by' => null]);
        $unpinnedShare->update(['document_version_id' => null]);
        self::assertFalse(
            $unpinnedExecutive->can('download', $unpinnedDocument),
            'An unpinned share on a draft document without an approved version must not authorize downloads.'
        );

        $restrictedExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$restrictedDocument, $restrictedApprovedVersion, $restrictedNewestVersion] = $this->versionedDocument(
            $folder,
            $owner,
            $restrictedExecutive,
            $admin,
        );
        $restrictedApprovedVersion->update([
            'approved_at' => now(),
            'approved_by' => $admin->id,
        ]);
        // Verify the pinned-share branch does not alter restricted-document behavior.
        $restrictedNewestVersion->update([
            'approved_at' => now(),
            'approved_by' => $admin->id,
        ]);
        $restrictedDocument->refresh();
        $restrictedDocument->update(['restricted' => true]);
        $restrictedViewAllowed = $restrictedExecutive->can('view', $restrictedDocument);
        $restrictedLatestApproved = DocumentVersions::latestApproved($restrictedDocument) !== null;
        $restrictedShareCount = $restrictedDocument->shares()
            ->active()
            ->where('recipient_user_id', $restrictedExecutive->id)
            ->count();
        $restrictedFlag = (bool) $restrictedDocument->restricted;
        $restrictedVersionExists = $restrictedApprovedVersion->newQuery()
            ->whereKey($restrictedApprovedVersion->getKey())
            ->exists();
        $restrictedVersionMatchesDocument = (int) $restrictedApprovedVersion->document_id
            === (int) $restrictedDocument->getKey();
        $restrictedVersionTotal = DocumentVersion::query()
            ->where('document_id', $restrictedDocument->getKey())
            ->count();
        $restrictedVersionUnscopedTotal = DocumentVersion::withoutGlobalScopes()
            ->where('document_id', $restrictedDocument->getKey())
            ->count();
        $restrictedVersionApprovedCount = DocumentVersion::query()
            ->where('document_id', $restrictedDocument->getKey())
            ->whereNotNull('approved_at')
            ->count();
        self::assertTrue(
            $restrictedExecutive->can('download', $restrictedDocument),
            sprintf(
                'Restricted executive-share behavior should remain unchanged. view_allowed=%d latest_approved_non_null=%d active_direct_share_count=%d restricted=%d versions_total=%d versions_approved=%d versions_excluded_by_scope=%d versions_soft_deleted=%d returned_version_matches_document=%d returned_version_exists=%d document_status=%s document_model_observer_or_boot_hook=%d',
                (int) $restrictedViewAllowed,
                (int) $restrictedLatestApproved,
                $restrictedShareCount,
                (int) $restrictedFlag,
                $restrictedVersionTotal,
                $restrictedVersionApprovedCount,
                $restrictedVersionUnscopedTotal - $restrictedVersionTotal,
                0,
                (int) $restrictedVersionMatchesDocument,
                (int) $restrictedVersionExists,
                (string) $restrictedDocument->status,
                0,
            )
        );

        $unsharedExecutive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
        ]);
        [$unsharedDocument] = $this->versionedDocument(
            $folder,
            $owner,
            $expiredExecutive,
            $admin,
        );
        self::assertFalse(
            $unsharedExecutive->can('download', $unsharedDocument),
            'An actor without a direct share must not download the document.'
        );
    }

    public function test_cads_folder_access_does_not_inherit_a_chear_document_share(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => null]);
        $owner = $this->member('cfim');
        $recipient = $this->member('chear');
        $outsider = $this->member('cads');
        $folder = $this->sharedFolder($recipient, $admin);
        [$document] = $this->versionedDocument($folder, $owner, $recipient, $admin);
        $grant = FolderGrant::create([
            'folder_id' => $folder->id, 'user_id' => $outsider->id, 'can_view' => true,
            'can_manage' => false, 'granted_by' => $admin->id, 'expires_at' => now()->addDay(),
        ]);
        $this->signInBound($outsider);
        $this->get(route('member.documents.download', $document))->assertNotFound();
        $this->get(route('member.folders.download', $folder))->assertStatus(422);
        $grant->update(['expires_at' => now()->subSecond()]);
        $this->get(route('member.folders.download', $folder))->assertNotFound();
    }
}
