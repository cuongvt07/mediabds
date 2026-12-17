<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nova_marketing_basket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('real_estate_listings')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'listing_id'], 'nova_marketing_basket_user_listing_uq');
        });

        Schema::create('nova_marketing_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 24)->index();
            $table->string('title', 180)->nullable();
            $table->text('body');
            $table->string('status', 24)->default('draft')->index();
            $table->text('published_url')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['created_by_user_id', 'status', 'updated_at'], 'nova_marketing_drafts_owner_status_idx');
        });

        Schema::create('nova_marketing_draft_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('nova_marketing_drafts')->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('real_estate_listings')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['draft_id', 'listing_id'], 'nova_marketing_draft_listing_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_marketing_draft_listings');
        Schema::dropIfExists('nova_marketing_drafts');
        Schema::dropIfExists('nova_marketing_basket_items');
    }
};
