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
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->string('ack_token_hash', 64)->nullable();
            $table->string('ack_recipient_hash', 64)->nullable();
            $table->timestamp('ack_expires_at')->nullable();
            $table->timestamp('ack_sent_at')->nullable();
            $table->foreignUuid('ack_grant_id')->nullable()->constrained('guest_delivery_grants')->nullOnDelete();
        });
        Schema::table('guest_delivery_grants', function (Blueprint $table): void {
            $table->timestamp('expired_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Guest receipt/audit history must be preserved; use a forward migration.');
    }
};
