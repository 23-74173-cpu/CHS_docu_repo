<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committee_requests', function (Blueprint $table): void {
            $table->foreignId('assigned_to')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->timestamp('due_at')->nullable()->after('response_note');
            $table->timestamp('completed_at')->nullable()->after('due_at');
            $table->text('resolution_notes')->nullable()->after('completed_at');
            $table->index(['status', 'due_at'], 'committee_requests_status_due_idx');
            $table->index(['assigned_to', 'status'], 'committee_requests_assignee_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('committee_requests', function (Blueprint $table): void {
            $table->dropForeign(['assigned_to']);
            $table->dropIndex('committee_requests_status_due_idx');
            $table->dropIndex('committee_requests_assignee_status_idx');
            $table->dropColumn('assigned_to');
            $table->dropColumn(['due_at', 'completed_at', 'resolution_notes']);
        });
    }
};
