<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('gsc_verification_code')->nullable()->after('blog_cta_whatsapp_message');
            $table->string('gtm_id', 50)->nullable()->after('gsc_verification_code');
            $table->string('ga4_measurement_id', 50)->nullable()->after('gtm_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['gsc_verification_code', 'gtm_id', 'ga4_measurement_id']);
        });
    }
};
