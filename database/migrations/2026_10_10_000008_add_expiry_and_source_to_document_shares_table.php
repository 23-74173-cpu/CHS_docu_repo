<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_shares', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('note');
            // How the share was created: admin legacy send, approved request,
            // accepted offer, or direct admin send.
            $table->string('source', 20)->default('admin')->after('expires_at');
            $table->foreignId('request_id')->nullable()->after('source')
                ->constrained('document_requests')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('document_shares', function (Blueprint $table) {
            $table->dropConstrainedForeignId('request_id');
            $table->dropColumn(['expires_at', 'source']);
        });
    }
};
