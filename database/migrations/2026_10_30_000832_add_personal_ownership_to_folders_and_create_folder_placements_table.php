<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table): void {
            $table->dropForeign('folders_parent_id_foreign');
            $table->foreign('parent_id')->references('id')->on('folders')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->after('committee_key')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('root_owner_key')->nullable();
            $table->index(['owner_id', 'scope', 'archived_at'], 'folders_owner_scope_archive_index');
        });

        // MySQL 8.0.45 cannot maintain a self-referencing foreign key on a
        // table with a generated column. Materialize the stable root owner key
        // instead; all child folders use the root owner's id, while committee
        // and shared roots use zero. Every legacy folder belongs to a
        // committee/shared scope, so zero is the compatible key before this
        // migration introduces any personal root.
        DB::table('folders')->update(['root_owner_key' => 0]);

        Schema::table('folders', function (Blueprint $table): void {
            $table->dropUnique('folders_sibling_unique');
            $table->unique(['scope', 'committee_key', 'root_owner_key', 'parent_id', 'name_normalized'], 'folders_sibling_owner_unique');
        });

        Schema::create('folder_placements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->constrained('folders')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'document_id'], 'folder_placements_user_document_unique');
            $table->index(['user_id', 'folder_id'], 'folder_placements_user_folder_index');
            $table->index('document_id', 'folder_placements_document_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_placements');

        // Drop the constrained owner column first: MySQL 8.0.45 refuses to
        // drop `folders_owner_scope_archive_index` while the owner foreign key
        // still needs to reach `owner_id` through it (error 1553).
        Schema::table('folders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::table('folders', function (Blueprint $table): void {
            $table->dropUnique('folders_sibling_owner_unique');
            $table->dropIndex('folders_owner_scope_archive_index');
            $table->dropColumn('root_owner_key');
            $table->dropForeign('folders_parent_id_foreign');
            $table->foreign('parent_id')->references('id')->on('folders')->restrictOnDelete();
            $table->unique(['parent_id', 'name_normalized'], 'folders_sibling_unique');
        });
    }
};
