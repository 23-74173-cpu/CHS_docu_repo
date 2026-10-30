<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table): void {
            $table->string('sibling_key', 64)
                ->charset('ascii')
                ->collation('ascii_bin')
                ->nullable()
                ->virtualAs("IF(archived_at IS NULL, SHA2(CONCAT_WS(CHAR(31), scope, COALESCE(committee_key, ''), COALESCE(root_owner_key, 0), COALESCE(parent_id, 0), name_normalized), 256), NULL)");
            $table->unique('sibling_key', 'folders_sibling_key_unique');
            $table->dropUnique('folders_sibling_owner_unique');
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table): void {
            $table->dropUnique('folders_sibling_key_unique');
            $table->dropColumn('sibling_key');
            $table->unique(['scope', 'committee_key', 'root_owner_key', 'parent_id', 'name_normalized'], 'folders_sibling_owner_unique');
        });
    }
};
