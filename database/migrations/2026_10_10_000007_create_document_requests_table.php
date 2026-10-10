<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requests', function (Blueprint $table) {
            $table->id();
            // 'request' = asking another committee; 'offer' = proposing a document.
            $table->string('kind', 10);
            // Extensible later (funds, assistance, tracking); documents only for now.
            $table->string('type', 40)->default('document_access');
            $table->string('from_committee_key', 60);
            $table->string('to_committee_key', 60);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 160);
            $table->text('purpose');
            $table->string('reference_no', 60)->nullable();
            // Set for offers (the proposed document); null for requests.
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('response_note')->nullable();
            $table->timestamps();

            $table->index(['to_committee_key', 'status']);
            $table->index(['from_committee_key', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requests');
    }
};
