<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_request_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['committee_request_id', 'created_at'], 'cr_activity_request_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_request_activities');
    }
};
