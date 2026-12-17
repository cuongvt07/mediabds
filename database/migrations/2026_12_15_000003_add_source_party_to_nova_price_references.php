<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nova_price_references', function (Blueprint $table) {
            $table->string('source_party', 180)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('nova_price_references', function (Blueprint $table) {
            $table->dropColumn('source_party');
        });
    }
};
