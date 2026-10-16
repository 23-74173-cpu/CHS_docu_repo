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
        Schema::table('committee_requests', function (Blueprint $table) {
            $table->string('source', 40)->default('internal')->after('kind');
            $table->string('requester_name', 120)->nullable()->after('subject');
            $table->string('requester_email', 255)->nullable()->after('requester_name');
            $table->string('external_form_id', 191)->nullable()->after('requester_email');
            $table->string('external_response_id', 191)->nullable()->after('external_form_id');
            $table->unique(['external_form_id', 'external_response_id'], 'committee_requests_external_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('committee_requests', function (Blueprint $table) {
            $table->dropUnique('committee_requests_external_unique');
            $table->dropColumn([
                'source',
                'requester_name',
                'requester_email',
                'external_form_id',
                'external_response_id',
            ]);
        });
    }
};
