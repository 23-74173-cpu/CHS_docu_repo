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
        Schema::create('committee_workflow_authority_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('authority_id')->nullable()->constrained('committee_workflow_authorities')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('committee_key', 60);
            $table->string('stage', 20);
            $table->string('action', 30);
            $table->boolean('previous_active')->nullable();
            $table->boolean('new_active')->nullable();
            $table->text('reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['committee_key', 'stage', 'created_at'], 'workflow_authority_events_lookup_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('committee_workflow_authority_events');
    }
};
