<?php

declare(strict_types=1);

use App\Enums\ProjectStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('color', 7)->default('#2563EB');
            $table->string('icon', 50)->default('folder');
            $table->date('start_date')->nullable();
            $table->date('target_end_date')->nullable();
            $table->string('status', 30)->default(ProjectStatus::InProgress->value);
            $table->text('notes')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status', 'deleted_at'], 'projects_user_status_deleted_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
