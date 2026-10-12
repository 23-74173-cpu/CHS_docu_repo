<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'committee_key'], 'users_role_committee_index');
        });

        Schema::table('document_shares', function (Blueprint $table) {
            $table->index(['expires_at', 'document_id'], 'shares_expiry_document_index');
        });

        Schema::table('document_requests', function (Blueprint $table) {
            $table->index(['kind', 'status'], 'requests_kind_status_index');
        });

        Schema::table('document_activities', function (Blueprint $table) {
            $table->index(['user_id', 'action', 'created_at'], 'activities_user_action_created_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_owner_read_index');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_owner_read_index');
        });
        Schema::table('document_activities', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        Schema::table('document_activities', function (Blueprint $table) {
            $table->dropIndex('activities_user_action_created_index');
            $table->index('user_id', 'document_activities_user_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropIndex('requests_kind_status_index');
        });
        Schema::table('document_shares', function (Blueprint $table) {
            $table->dropIndex('shares_expiry_document_index');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_committee_index');
        });
    }
};
