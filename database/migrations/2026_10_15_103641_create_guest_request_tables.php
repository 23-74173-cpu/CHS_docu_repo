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
        Schema::create('council_roster_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 255);
            $table->string('committee_key', 60);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['email', 'committee_key']);
        });

        Schema::create('guest_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('form_id', 191);
            $table->string('google_response_id', 191);
            $table->string('committee_key', 60)->index();
            $table->string('requester_name', 120);
            $table->string('requester_email', 255);
            $table->boolean('email_verified')->default(false);
            $table->foreignId('roster_entry_id')->nullable()->constrained('council_roster_entries')->nullOnDelete();
            $table->string('eligibility_status', 30)->default('unverified');
            $table->foreignId('email_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('email_confirmed_at')->nullable();
            $table->string('request_type', 60);
            $table->text('details');
            $table->timestamp('submitted_at');
            $table->json('raw_payload');
            $table->string('source', 40)->default('Google Forms / Guest');
            $table->string('status', 30)->default('pending_review');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('review_claimed_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approval_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->unique(['form_id', 'google_response_id'], 'guest_requests_form_response_unique');
            $table->index(['committee_key', 'status']);
        });

        Schema::create('guest_request_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guest_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('guest_request_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guest_request_id')->constrained()->cascadeOnDelete();
            $table->string('drive_file_id', 255);
            $table->string('name', 255);
            $table->string('stored_path', 255)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('status', 30)->default('unavailable');
            $table->timestamps();
        });

        Schema::create('guest_import_receipts', function (Blueprint $table): void {
            $table->id();
            $table->char('signature_hash', 64)->unique();
            $table->foreignId('guest_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('signed_at');
            $table->timestamps();
        });

        Schema::create('guest_delivery_grants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('guest_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_email', 255);
            $table->char('token_hash', 64);
            $table->timestamp('expires_at');
            $table->unsignedInteger('download_limit');
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index('guest_request_id');
        });

        Schema::create('guest_delivery_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guest_request_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('guest_delivery_grant_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamp('queued_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_delivery_attempts');
        Schema::dropIfExists('guest_delivery_grants');
        Schema::dropIfExists('guest_import_receipts');
        Schema::dropIfExists('guest_request_attachments');
        Schema::dropIfExists('guest_request_activities');
        Schema::dropIfExists('guest_requests');
        Schema::dropIfExists('council_roster_entries');
    }
};
