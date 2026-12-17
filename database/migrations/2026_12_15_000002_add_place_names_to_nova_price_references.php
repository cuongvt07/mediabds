<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nova_price_references', function (Blueprint $table) {
            $table->string('province_name', 100)->nullable()->after('ward_id');
            $table->string('district_name', 100)->nullable()->after('province_name');
            $table->string('ward_name', 100)->nullable()->after('district_name');
        });
    }

    public function down(): void
    {
        Schema::table('nova_price_references', function (Blueprint $table) {
            $table->dropColumn(['province_name', 'district_name', 'ward_name']);
        });
    }
};
