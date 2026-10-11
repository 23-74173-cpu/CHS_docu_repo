<?php

use App\Services\ContactDirectory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('council_contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 160);
            $table->string('email', 255);
            $table->string('status', 32)->default('verified');
            $table->text('verification_note')->nullable();
            $table->json('assignments')->nullable();
            $table->timestamps();
        });

        ContactDirectory::sync();
    }

    public function down(): void
    {
        Schema::dropIfExists('council_contacts');
    }
};
