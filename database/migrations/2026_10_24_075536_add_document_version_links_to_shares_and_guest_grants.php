<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pin existing shares and guest delivery grants to the approved version
     * that was current when the grant was created. A later revision must not
     * silently change what an already-authorized recipient can download.
     */
    public function up(): void
    {
        Schema::table('document_shares', function (Blueprint $table): void {
            $table->foreignId('document_version_id')->nullable()->after('document_id')
                ->constrained('document_versions')->nullOnDelete();
        });

        Schema::table('guest_delivery_grants', function (Blueprint $table): void {
            $table->foreignId('document_version_id')->nullable()->after('document_id')
                ->constrained('document_versions')->nullOnDelete();
        });

        DB::table('document_shares')->orderBy('id')->chunkById(200, function ($shares): void {
            foreach ($shares as $share) {
                $versionId = DB::table('document_versions')
                    ->where('document_id', $share->document_id)
                    ->whereNotNull('approved_at')
                    ->orderByDesc('version_number')
                    ->value('id');
                if ($versionId !== null) {
                    DB::table('document_shares')->where('id', $share->id)->update(['document_version_id' => $versionId]);
                }
            }
        });

        DB::table('guest_delivery_grants')->orderBy('id')->chunkById(200, function ($grants): void {
            foreach ($grants as $grant) {
                $versionId = DB::table('document_versions')
                    ->where('document_id', $grant->document_id)
                    ->whereNotNull('approved_at')
                    ->orderByDesc('version_number')
                    ->value('id');
                if ($versionId !== null) {
                    DB::table('guest_delivery_grants')->where('id', $grant->id)->update(['document_version_id' => $versionId]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('guest_delivery_grants', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('document_version_id');
        });

        Schema::table('document_shares', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('document_version_id');
        });
    }
};
