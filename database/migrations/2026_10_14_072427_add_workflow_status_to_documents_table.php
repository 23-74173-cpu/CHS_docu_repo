<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('status', 30)->default('draft')->after('restricted');
            $table->index(['committee_key', 'status'], 'documents_committee_status_index');
            $table->index('status', 'documents_status_index');
        });

        // Existing rows predate the workflow: they remain visible and keep
        // their shares. Backfill them as approved with a reversible "legacy"
        // history entry (down() removes exactly these rows, then the column).
        DB::table('documents')->where('status', 'draft')->update(['status' => 'approved']);

        $now = now();
        $rows = DB::table('documents')->select('id', 'uploaded_by')->get();
        foreach ($rows as $row) {
            $exists = DB::table('document_status_histories')
                ->where('document_id', $row->id)
                ->exists();
            if (! $exists) {
                DB::table('document_status_histories')->insert([
                    'document_id' => $row->id,
                    'from_status' => null,
                    'to_status' => 'approved',
                    'actor_id' => $row->uploaded_by,
                    'feedback' => 'Legacy document backfilled as approved.',
                    'is_override' => false,
                    'meta' => json_encode(['legacy' => true]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('document_status_histories')
            ->where('feedback', 'Legacy document backfilled as approved.')
            ->whereNull('from_status')
            ->where('to_status', 'approved')
            ->delete();

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_committee_status_index');
            $table->dropIndex('documents_status_index');
            $table->dropColumn('status');
        });
    }
};
