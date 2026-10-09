<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            // Recipient committee key (plain string, see documents migration).
            $table->string('committee_key', 60);
            $table->foreignId('shared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'committee_key']);
            $table->index('committee_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_shares');
    }
};
