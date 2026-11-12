<?php

namespace Tests\Unit;

use App\Models\DocumentShare;
use App\Models\FolderGrant;
use App\Support\ProtectedGrantState;
use PHPUnit\Framework\TestCase;

final class ProtectedGrantStateTest extends TestCase
{
    public function test_document_projection_retains_scope_and_version_but_no_recipient_name_or_note(): void
    {
        $this->assertTrue(class_exists(ProtectedGrantState::class), 'Grant projection is missing.');
        $share = new DocumentShare;
        $share->setRawAttributes(['id' => 1, 'document_id' => 2, 'document_version_id' => 3, 'recipient_user_id' => 4, 'note' => 'synthetic private note', 'expires_at' => null], true);
        $state = ProtectedGrantState::document($share);
        $this->assertSame('4', $state['recipient_key']);
        $this->assertSame('3', $state['version_id']);
        $this->assertTrue($state['active']);
        $this->assertStringNotContainsString('note', json_encode($state));
    }

    public function test_unpinned_share_projects_a_null_version_not_an_empty_id(): void
    {
        // QA-8.10-17: legacy or version-deleted shares have no pinned version (nullable FK).
        $share = new DocumentShare;
        $share->setRawAttributes(['id' => 1, 'document_id' => 2, 'document_version_id' => null, 'committee_key' => 'chear', 'expires_at' => null], true);
        $state = ProtectedGrantState::document($share);
        $this->assertArrayHasKey('version_id', $state);
        $this->assertNull($state['version_id']);
        $this->assertSame('chear', $state['recipient_key']);
    }

    public function test_folder_projection_has_only_the_approved_access_fields(): void
    {
        $this->assertTrue(class_exists(ProtectedGrantState::class));
        $grant = new FolderGrant;
        $grant->setRawAttributes(['id' => 1, 'folder_id' => 2, 'user_id' => null, 'committee_key' => 'cfim', 'can_view' => 1, 'can_manage' => 0, 'expires_at' => null], true);
        $state = ProtectedGrantState::folder($grant);
        $this->assertSame('cfim', $state['subject_key']);
        $this->assertTrue($state['can_view']);
        $this->assertFalse($state['can_manage']);
    }
}
