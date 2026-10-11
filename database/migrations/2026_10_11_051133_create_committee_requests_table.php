<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_requests', function (Blueprint $table) {
            $table->id();
            $table->string('committee_key', 60);
            $table->string('kind', 20);
            $table->string('submission_key', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 160);
            $table->json('payload');
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('response_note')->nullable();
            $table->text('secretariat_remarks')->nullable();
            $table->timestamps();

            $table->index(['committee_key', 'status']);
            $table->index(['created_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_requests');
    }
};
