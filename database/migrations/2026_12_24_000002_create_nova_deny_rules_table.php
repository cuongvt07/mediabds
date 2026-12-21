<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_deny_rules', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 8); // user | role
            $table->foreignId('subject_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('subject_role', 32)->nullable();
            $table->string('permission', 32); // contact.view | document.view | *
            $table->foreignId('listing_id')->nullable()->constrained('real_estate_listings')->cascadeOnDelete();
            $table->text('reason');
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disabled_at')->nullable();
            $table->foreignId('disabled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('disabled_reason')->nullable();
            $table->timestamps();

            $table->index(['disabled_at', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_deny_rules');
    }
};
