<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_pinned_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->constrained('folders')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'folder_id'], 'user_pinned_folders_user_folder_unique');
            $table->index(['user_id', 'created_at'], 'user_pinned_folders_user_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_pinned_folders');
    }
};
