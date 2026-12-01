<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 80);
            $table->string('idempotency_key', 191)->unique();
            $table->string('channel', 20)->default('email');
            $table->string('recipient', 191);
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->json('payload_meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'created_at'], 'notification_deliveries_user_status_idx');
            $table->index(['status', 'updated_at'], 'notification_deliveries_status_updated_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
