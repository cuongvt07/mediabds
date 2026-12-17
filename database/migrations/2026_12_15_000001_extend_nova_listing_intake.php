<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nova_listing_workflows', function (Blueprint $table) {
            $table->string('precise_address')->nullable();
            $table->string('land_type', 80)->nullable();
            $table->decimal('construction_area', 12, 2)->nullable();
            $table->decimal('usable_area', 12, 2)->nullable();
            $table->string('legal_status', 80)->nullable();
            $table->text('legal_notes')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('owner_phone', 32)->nullable();
            $table->json('media_paths')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('nova_listing_workflows', function (Blueprint $table) {
            $table->dropColumn([
                'precise_address', 'land_type', 'construction_area', 'usable_area',
                'legal_status', 'legal_notes', 'owner_name', 'owner_phone', 'media_paths',
            ]);
        });
    }
};
