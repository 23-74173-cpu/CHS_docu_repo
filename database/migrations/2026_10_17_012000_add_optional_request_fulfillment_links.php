<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('document_requests', function (Blueprint $table): void {
            $table->foreignId('requested_document_id')->nullable()->constrained('documents')->nullOnDelete();
        });
        Schema::table('committee_requests', function (Blueprint $table): void {
            $table->foreignId('document_request_id')->nullable()->constrained('document_requests')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Preserve optional fulfillment links; use a forward migration.');
    }
};
