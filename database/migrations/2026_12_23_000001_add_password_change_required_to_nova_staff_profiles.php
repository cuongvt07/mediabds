<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nova_staff_profiles', function (Blueprint $table): void {
            // Set when an admin/CLI chose the password for the person; cleared once they pick their own.
            $table->timestamp('password_change_required_at')->nullable()->after('activated_at');
        });
    }

    public function down(): void
    {
        Schema::table('nova_staff_profiles', function (Blueprint $table): void {
            $table->dropColumn('password_change_required_at');
        });
    }
};
