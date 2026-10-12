<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('document_shares', function (Blueprint $table): void {
            $table->string('committee_key', 60)->nullable()->change();
            $table->foreignId('recipient_user_id')->nullable()->after('committee_key')->constrained('users')->restrictOnDelete();
            $table->unique(['document_id', 'recipient_user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('document_shares')->whereNotNull('recipient_user_id')->orWhereNull('committee_key')->exists()) {
            throw new LogicException('Cannot roll back direct document sharing while recipient grants exist. Explicitly revoke or migrate these grants before retrying; no schema or recipient data was changed.');
        }

        Schema::table('document_shares', function (Blueprint $table): void {
            $table->dropUnique(['document_id', 'recipient_user_id']);
            $table->dropForeign(['recipient_user_id']);
            $table->dropColumn('recipient_user_id');
            $table->string('committee_key', 60)->nullable(false)->change();
        });
    }
};
