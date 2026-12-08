<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('event', 60);
            $table->string('channel', 20); // whatsapp, email
            $table->string('provider', 30)->default('log'); // log, fonnte, wablas, smtp
            $table->string('recipient_name')->nullable();
            $table->string('recipient_target');
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('status', 20)->default('queued'); // queued, sent, failed, skipped
            $table->text('response_payload')->nullable();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['channel', 'status', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
