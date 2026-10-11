<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_committee_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('committee_key', 60);
            $table->string('position', 120)->default('Member');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'committee_key', 'position'], 'user_committee_assignment_unique');
            $table->index(['committee_key', 'active']);
        });

        $known = array_keys((array) config('committees.operational', []));
        DB::table('users')
            ->whereNotNull('committee_key')
            ->whereIn('committee_key', $known)
            ->orderBy('id')
            ->each(function (object $user): void {
                DB::table('user_committee_assignments')->insert([
                    'user_id' => $user->id,
                    'committee_key' => $user->committee_key,
                    'position' => $user->position ?: 'Member',
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_committee_assignments');
    }
};
