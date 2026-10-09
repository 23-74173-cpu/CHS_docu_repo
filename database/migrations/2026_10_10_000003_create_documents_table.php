<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            // Owning committee key (matches users.committee_key / CMS ids).
            // Plain string on purpose: committees have no table and their
            // identifiers must not change.
            $table->string('committee_key', 60);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('original_name', 255);
            $table->string('stored_path', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->char('hash', 64);
            $table->timestamps();
            $table->softDeletes();

            $table->index('committee_key');
            $table->index('uploaded_by');
            $table->index('hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
