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
        Schema::create('committee_workflow_authorities', function (Blueprint $table) {
            $table->id();
            $table->string('committee_key', 60);
            $table->string('stage', 20);
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['committee_key', 'stage', 'user_id'], 'workflow_authority_identity_unique');
            $table->index(['committee_key', 'stage', 'active'], 'workflow_authority_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('committee_workflow_authorities');
    }
};
