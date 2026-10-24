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
            $table->foreignId('folder_id')
                ->nullable()
                ->after('committee_key')
                ->constrained('folders')
                ->nullOnDelete();
        });

        // Preserve every existing document row. Only the organizational
        // pointer is backfilled; ownership, binary path, hash, status,
        // shares, approval history and request links are untouched.
        $roots = DB::table('folders')
            ->whereNull('parent_id')
            ->where('scope', 'committee')
            ->whereNotNull('committee_key')
            ->pluck('id', 'committee_key');

        foreach ($roots as $committeeKey => $folderId) {
            DB::table('documents')
                ->where('committee_key', $committeeKey)
                ->whereNull('folder_id')
                ->update(['folder_id' => $folderId]);
        }
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['folder_id']);
            // MySQL keeps the implicit foreign-key index after the constraint
            // is dropped; dropping the column removes it with the column.
            $table->dropColumn('folder_id');
        });
    }
};
