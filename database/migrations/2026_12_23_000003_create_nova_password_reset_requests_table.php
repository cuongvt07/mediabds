<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_password_reset_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('staff_user_id')->index();
            $table->string('status', 16)->default('pending')->index(); // pending | done | dismissed
            $table->string('requested_ip', 45)->nullable();
            $table->unsignedBigInteger('handled_by_user_id')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->text('handler_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_password_reset_requests');
    }
};
