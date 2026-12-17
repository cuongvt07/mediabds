<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('staff_code')->nullable()->unique();
            $table->string('nova_role', 32)->default('ctv')->index();
            $table->string('status', 32)->default('pending_approval')->index();
            // The original recruiter is a separate, stable relationship from the current manager tree.
            $table->foreignId('recruiter_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('nova_staff_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('branch', 24); // ctv | expert
            $table->string('status', 24)->default('pending'); // pending | active | rejected | ended
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['staff_user_id', 'branch', 'status'], 'nova_staff_rel_staff_branch_status_idx');
            $table->index(['manager_user_id', 'branch', 'status'], 'nova_staff_rel_manager_branch_status_idx');
        });

        Schema::create('nova_listing_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->unique()->constrained('real_estate_listings')->restrictOnDelete();
            $table->foreignId('source_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('entered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('duplicate_of_listing_id')->nullable()->constrained('real_estate_listings')->nullOnDelete();
            $table->string('status', 32)->default('new_submitted')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('nova_valuations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('real_estate_listings')->restrictOnDelete();
            $table->string('valuation_type', 32); // asking | verified_transaction | government_reference | ai_estimate | expert_proposal | approved_final
            $table->decimal('amount', 18, 2);
            $table->char('currency', 3)->default('VND');
            $table->string('status', 24)->default('recorded'); // recorded | proposed | approved | rejected
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('source', 255)->nullable();
            $table->text('rationale')->nullable();
            $table->json('evidence')->nullable();
            $table->timestamps();

            $table->index(['listing_id', 'valuation_type', 'created_at'], 'nova_valuations_listing_type_created_idx');
        });

        Schema::create('nova_price_references', function (Blueprint $table) {
            $table->id();
            $table->string('province_id', 16)->nullable();
            $table->string('district_id', 16)->nullable();
            $table->string('ward_id', 16)->nullable();
            $table->string('street_name')->nullable();
            $table->string('street_segment')->nullable();
            $table->string('property_type', 80)->nullable();
            $table->string('land_type', 80)->nullable();
            $table->unsignedTinyInteger('position')->nullable(); // 1..4, per valuation guide
            $table->boolean('is_corner_lot')->nullable();
            $table->decimal('land_area', 12, 2)->nullable();
            $table->decimal('front_width', 10, 2)->nullable();
            $table->decimal('construction_area', 12, 2)->nullable();
            $table->string('house_condition', 80)->nullable();
            $table->string('reference_type', 32); // verified_transaction | government_rate | market_asking
            $table->decimal('total_price', 18, 2);
            $table->decimal('price_per_square_meter', 18, 2)->nullable();
            $table->char('currency', 3)->default('VND');
            $table->date('observed_at')->nullable();
            $table->string('source', 255)->nullable();
            $table->string('verification_status', 24)->default('unverified')->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('evidence')->nullable();
            $table->timestamps();

            $table->index(['province_id', 'district_id', 'ward_id', 'observed_at'], 'nova_price_refs_area_date_idx');
            $table->index(['property_type', 'land_type', 'reference_type'], 'nova_price_refs_property_type_idx');
        });

        Schema::create('nova_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 80)->index();
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('reason')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id'], 'nova_audit_subject_idx');
            $table->index(['actor_user_id', 'created_at'], 'nova_audit_actor_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_audit_logs');
        Schema::dropIfExists('nova_price_references');
        Schema::dropIfExists('nova_valuations');
        Schema::dropIfExists('nova_listing_workflows');
        Schema::dropIfExists('nova_staff_relationships');
        Schema::dropIfExists('nova_staff_profiles');
    }
};
