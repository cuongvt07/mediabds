<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nova_customer_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('transaction_type', 24)->default('sale');
            $table->string('source', 120)->nullable();
            $table->string('lifecycle_status', 32)->default('new')->index();
            $table->string('property_type', 80)->nullable();
            $table->string('province_name')->nullable();
            $table->string('district_name')->nullable();
            $table->string('ward_name')->nullable();
            $table->decimal('budget_from', 15, 0)->nullable();
            $table->decimal('budget_to', 15, 0)->nullable();
            $table->decimal('area_from', 10, 2)->nullable();
            $table->decimal('area_to', 10, 2)->nullable();
            $table->text('criteria_notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['province_name', 'district_name', 'property_type'], 'nova_customer_needs_filter_idx');
        });

        Schema::create('nova_customer_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('customer_need_id')->nullable()->constrained('nova_customer_needs')->nullOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->string('appointment_type', 32)->default('call');
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('scheduled')->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'scheduled_at'], 'nova_customer_appointments_customer_time_idx');
        });

        Schema::create('nova_customer_listing_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('customer_need_id')->constrained('nova_customer_needs')->restrictOnDelete();
            $table->foreignId('listing_id')->constrained('real_estate_listings')->restrictOnDelete();
            $table->unsignedTinyInteger('score');
            $table->json('criteria')->nullable();
            $table->string('status', 24)->default('suggested')->index(); // suggested | confirmed | dismissed | introduced
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['customer_need_id', 'listing_id'], 'nova_customer_listing_match_unique');
            $table->index(['customer_id', 'status'], 'nova_customer_listing_match_customer_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_customer_listing_matches');
        Schema::dropIfExists('nova_customer_appointments');
        Schema::dropIfExists('nova_customer_needs');
    }
};
