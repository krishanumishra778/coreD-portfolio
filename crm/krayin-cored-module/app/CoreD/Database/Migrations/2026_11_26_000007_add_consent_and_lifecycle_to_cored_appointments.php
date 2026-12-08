<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cored_appointments', function (Blueprint $table) {
            $table->dateTime('consent_at')->nullable();           // when the visitor accepted the Terms and Privacy Notice for this request
            $table->string('consent_version', 24)->nullable();     // version label of the privacy copy shown (config cored.consent_version)
            $table->string('consent_scope', 60)->nullable();       // e.g. "terms,privacy"
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cored_appointments', function (Blueprint $table) {
            $table->dropColumn(['consent_at', 'consent_version', 'consent_scope', 'confirmed_at', 'cancelled_at', 'cancel_reason']);
        });
    }
};
