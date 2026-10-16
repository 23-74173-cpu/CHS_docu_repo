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
        Schema::table('guest_requests', function (Blueprint $table): void {
            $table->string('tracking_number', 120)->nullable()->unique()->after('decision_note');
            $table->foreignId('tracking_assigned_by')->nullable()->after('tracking_number')->constrained('users')->nullOnDelete();
            $table->timestamp('tracking_assigned_at')->nullable()->after('tracking_assigned_by');
            $table->text('tracking_assignment_note')->nullable()->after('tracking_assigned_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_requests', function (Blueprint $table): void {
            $table->dropForeign(['tracking_assigned_by']);
            $table->dropUnique('guest_requests_tracking_number_unique');
            $table->dropColumn(['tracking_number', 'tracking_assigned_by', 'tracking_assigned_at', 'tracking_assignment_note']);
        });
    }
};
