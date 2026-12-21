<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Apartment-only attributes live beside the canonical listing; houses/land never get a row.
        // unit_code and negotiable_price are protected fields: they are never shown in inventory screens.
        Schema::create('nova_apartment_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->unique()->constrained('real_estate_listings')->cascadeOnDelete();
            $table->string('project_name', 150);
            $table->string('tower', 60)->nullable();
            $table->string('unit_code', 40)->nullable();
            $table->string('unit_type', 40)->nullable();
            $table->decimal('net_area', 10, 2)->nullable();
            $table->decimal('gross_area', 10, 2)->nullable();
            $table->unsignedSmallInteger('floor_level')->nullable();
            $table->string('balcony_direction', 30)->nullable();
            $table->string('view_type', 60)->nullable();
            $table->decimal('negotiable_price', 15, 2)->nullable();
            $table->string('red_book', 30)->nullable();
            $table->string('sale_contract', 30)->nullable();
            $table->string('ownership_term', 40)->nullable();
            $table->string('mortgage_status', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_apartment_details');
    }
};
