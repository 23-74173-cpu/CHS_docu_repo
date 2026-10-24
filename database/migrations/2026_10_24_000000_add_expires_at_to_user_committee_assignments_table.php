<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Time-bound committee assignments. Nullable for existing rows; the
     * application treats a past timestamp as inactive.
     */
    public function up(): void
    {
        Schema::table('user_committee_assignments', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('user_committee_assignments', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
    }
};
