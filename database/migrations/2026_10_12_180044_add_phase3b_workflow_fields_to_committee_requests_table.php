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
        Schema::table('committee_requests', function (Blueprint $table) {
            $table->string('workflow_stage', 20)->nullable()->after('status');
            $table->foreignId('reviewed_by')->nullable()->after('workflow_stage')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('review_note')->nullable()->after('reviewed_at');
            $table->foreignId('approval_assignee_id')->nullable()->after('review_note')->constrained('users')->nullOnDelete();
            $table->foreignId('approval_assignment_id')->nullable()->after('approval_assignee_id')->constrained('user_committee_assignments')->nullOnDelete();
            $table->string('approval_position_snapshot', 120)->nullable()->after('approval_assignment_id');
            $table->timestamp('approval_assigned_at')->nullable()->after('approval_position_snapshot');
            $table->foreignId('approval_reassigned_by')->nullable()->after('approval_assigned_at')->constrained('users')->nullOnDelete();
            $table->text('approval_reassignment_reason')->nullable()->after('approval_reassigned_by');
            $table->index(['committee_key', 'status', 'workflow_stage'], 'committee_requests_stage_queue_idx');
            $table->index(['assigned_to', 'status', 'workflow_stage'], 'committee_requests_reviewer_stage_idx');
            $table->index(['approval_assignee_id', 'status', 'workflow_stage'], 'committee_requests_approver_stage_idx');
        });

        DB::table('committee_requests')
            ->where('status', 'pending')
            ->whereNull('workflow_stage')
            ->update(['workflow_stage' => 'submitted']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('committee_requests', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropForeign(['approval_assignee_id']);
            $table->dropForeign(['approval_assignment_id']);
            $table->dropForeign(['approval_reassigned_by']);
            $table->dropIndex('committee_requests_stage_queue_idx');
            $table->dropIndex('committee_requests_reviewer_stage_idx');
            $table->dropIndex('committee_requests_approver_stage_idx');
            $table->dropColumn([
                'workflow_stage',
                'reviewed_by',
                'reviewed_at',
                'review_note',
                'approval_assignee_id',
                'approval_assignment_id',
                'approval_position_snapshot',
                'approval_assigned_at',
                'approval_reassigned_by',
                'approval_reassignment_reason',
            ]);
        });
    }
};
