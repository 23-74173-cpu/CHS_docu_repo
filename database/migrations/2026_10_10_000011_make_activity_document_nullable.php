<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Request-lifecycle events (requested/declined/cancelled) belong to
        // a request, not yet to any document.
        Schema::table('document_activities', function (Blueprint $table) {
            $table->dropForeign(['document_id']);
            $table->unsignedBigInteger('document_id')->nullable()->change();
            $table->foreign('document_id')->references('id')->on('documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('document_activities', function (Blueprint $table) {
            $table->dropForeign(['document_id']);
            $table->unsignedBigInteger('document_id')->nullable(false)->change();
            $table->foreign('document_id')->references('id')->on('documents')->cascadeOnDelete();
        });
    }
};
