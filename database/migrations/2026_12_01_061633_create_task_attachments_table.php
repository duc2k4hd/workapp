<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('attachable_type', 100);
            $table->unsignedBigInteger('attachable_id');
            $table->string('disk', 20)->default('local');
            $table->string('path', 255);
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['attachable_type', 'attachable_id', 'deleted_at'], 'task_attachments_morph_idx');
            $table->index(['user_id', 'deleted_at'], 'task_attachments_user_del_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_attachments');
    }
};
