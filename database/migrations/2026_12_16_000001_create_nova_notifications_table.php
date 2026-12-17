<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nova_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipient_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('nova_tasks')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('dedupe_key', 120)->unique();
            $table->string('title', 180);
            $table->text('body')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_user_id', 'read_at', 'created_at'], 'nova_notifications_recipient_read_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_notifications');
    }
};
