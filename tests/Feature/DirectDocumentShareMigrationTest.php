<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class DirectDocumentShareMigrationTest extends TestCase
{
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        try {
            $this->truncateTablesForAllConnections();
        } finally {
            parent::tearDown();
        }
    }

    private function document(): Document
    {
        return Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => User::factory()->create()->id,
            'title' => 'Fictional rollback fixture',
            'original_name' => 'fixture.txt',
            'stored_path' => 'fixture.txt',
            'mime_type' => 'text/plain',
            'size' => 1,
            'hash' => hash('sha256', 'rollback-fixture'),
        ]);
    }

    public function test_rollback_refuses_direct_grants_before_changing_schema_or_data(): void
    {
        $recipient = User::factory()->create();
        $share = DocumentShare::create([
            'document_id' => $this->document()->id,
            'recipient_user_id' => $recipient->id,
            'source' => DocumentShare::SOURCE_ADMIN,
        ]);
        $migration = require database_path('migrations/2026_10_11_232220_add_recipient_user_to_document_shares_table.php');

        try {
            $migration->down();
            $this->fail('Rollback must not discard direct recipient identity.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('Explicitly revoke or migrate', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('document_shares', 'recipient_user_id'));
        $this->assertDatabaseHas('document_shares', ['id' => $share->id, 'recipient_user_id' => $recipient->id]);
    }

    public function test_rollback_preserves_committee_grants_when_no_direct_grants_exist(): void
    {
        $share = DocumentShare::create([
            'document_id' => $this->document()->id,
            'committee_key' => 'chear',
            'source' => DocumentShare::SOURCE_ADMIN,
        ]);
        $migration = require database_path('migrations/2026_10_11_232220_add_recipient_user_to_document_shares_table.php');
        $migration->down();

        $this->assertFalse(Schema::hasColumn('document_shares', 'recipient_user_id'));
        $this->assertDatabaseHas('document_shares', ['id' => $share->id, 'committee_key' => 'chear']);

        $migration->up();
        $this->assertDatabaseHas('document_shares', ['id' => $share->id, 'committee_key' => 'chear', 'recipient_user_id' => null]);
    }

    public function test_recipient_deletion_is_rejected_without_orphaning_the_grant(): void
    {
        $recipient = User::factory()->create();
        $share = DocumentShare::create([
            'document_id' => $this->document()->id,
            'recipient_user_id' => $recipient->id,
            'source' => DocumentShare::SOURCE_ADMIN,
        ]);

        try {
            $recipient->delete();
            $this->fail('An account with a direct grant must not be deleted implicitly.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', $exception->getCode());
        }

        $this->assertDatabaseHas('users', ['id' => $recipient->id]);
        $this->assertDatabaseHas('document_shares', ['id' => $share->id, 'recipient_user_id' => $recipient->id]);
    }
}
