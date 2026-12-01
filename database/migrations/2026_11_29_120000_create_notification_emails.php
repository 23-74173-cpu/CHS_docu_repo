<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per queued member email. The unique key is the duplicate guard;
     * delivery status is the queue's own retry/failure bookkeeping plus
     * sent_at. No recipient address or message body is stored here.
     */
    public function up(): void
    {
        Schema::create('notification_emails', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('dedupe_key', 64)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Notification email history requires an approved forward retention migration.');
    }
};
