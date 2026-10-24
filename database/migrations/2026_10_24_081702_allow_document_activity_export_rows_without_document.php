<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CSV export is a document-domain audit event that is not attached to one
     * document. Keep the existing activity table and allow a null document_id
     * for export rows instead of creating a parallel audit store.
     */
    public function up(): void
    {
        Schema::table('document_activities', function (Blueprint $table): void {
            $table->foreignId('document_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('document_activities')->whereNull('document_id')->delete();

        Schema::table('document_activities', function (Blueprint $table): void {
            $table->foreignId('document_id')->nullable(false)->change();
        });
    }
};
