<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nova_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('customer_need_id')->nullable()->constrained('nova_customer_needs')->nullOnDelete();
            $table->foreignId('assignee_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('due_at')->nullable()->index();
            $table->dateTime('remind_at')->nullable()->index();
            $table->string('status', 24)->default('open')->index();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->index(['assignee_user_id', 'status', 'due_at'], 'nova_tasks_assignee_status_due_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_tasks');
    }
};
