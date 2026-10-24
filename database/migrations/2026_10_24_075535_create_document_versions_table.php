<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Immutable document binaries. The documents row keeps the current
     * version's file metadata for fast listing; every revision also gets its
     * own row and storage key. Existing files are backfilled as version 1.
     */
    public function up(): void
    {
        Schema::create('document_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('original_name', 255);
            $table->string('stored_path', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->char('hash', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revision_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['document_id', 'version_number']);
            $table->index(['document_id', 'approved_at']);
            $table->index('stored_path');
        });

        // Backfill without touching storage. approved_at records the known
        // approval state, not a reconstructed approver; legacy approval actor
        // attribution remains in document_status_histories.
        DB::table('documents')->orderBy('id')->chunkById(200, function ($documents): void {
            $now = now();
            $rows = [];
            foreach ($documents as $document) {
                $rows[] = [
                    'document_id' => $document->id,
                    'version_number' => 1,
                    'original_name' => $document->original_name,
                    'stored_path' => $document->stored_path,
                    'mime_type' => $document->mime_type,
                    'size' => $document->size,
                    'hash' => $document->hash,
                    'uploaded_by' => $document->uploaded_by,
                    'revision_note' => 'Initial version backfilled during Phase 4 migration; file bytes were not changed.',
                    'approved_at' => $document->status === 'approved' ? ($document->updated_at ?? $document->created_at ?? $now) : null,
                    'approved_by' => null,
                    'created_at' => $document->created_at ?? $now,
                    'updated_at' => $document->updated_at ?? $now,
                ];
            }
            if ($rows !== []) {
                DB::table('document_versions')->insert($rows);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
