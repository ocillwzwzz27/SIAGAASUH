<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_sessions', function (Blueprint $table) {
            $table->decimal('caregiver_lat', 10, 7)->nullable()->after('paid_at');
            $table->decimal('caregiver_lng', 10, 7)->nullable()->after('caregiver_lat');
            $table->timestamp('caregiver_location_at')->nullable()->after('caregiver_lng');
        });
    }

    public function down(): void
    {
        Schema::table('care_sessions', function (Blueprint $table) {
            $table->dropColumn(['caregiver_lat', 'caregiver_lng', 'caregiver_location_at']);
        });
    }
};
