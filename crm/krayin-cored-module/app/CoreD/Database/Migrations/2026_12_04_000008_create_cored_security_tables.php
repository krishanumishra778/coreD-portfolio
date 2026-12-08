<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CRM > Security: editable alert settings, a log of every malware-scan attempt (uploads, re-scans and self-tests), and
 * scan bookkeeping on requirement attachments. Additive only; down() drops exactly what up() adds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cored_settings', function (Blueprint $t) {
            $t->string('key', 64)->primary();
            $t->text('value')->nullable();
            $t->unsignedInteger('updated_by')->nullable();
            $t->timestamps();
        });

        Schema::create('cored_scan_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('attachment_id')->nullable()->index();
            $t->string('engine', 16);                     // local | clamd | clamdscan | clamscan | cloudmersive | none
            $t->string('result', 12)->index();            // clean | infected | error | too_large | none
            $t->string('signature', 120)->nullable();     // threat name reported by the engine (never file content)
            $t->string('error', 120)->nullable();
            $t->unsignedInteger('ms')->default(0);
            $t->boolean('is_test')->default(false);
            $t->unsignedInteger('user_id')->nullable();   // who ran a self-test or manual re-scan
            $t->timestamp('created_at')->nullable()->index();
        });

        Schema::table('cored_requirement_attachments', function (Blueprint $t) {
            $t->string('scan_engine', 16)->nullable()->after('state_reason');
            $t->unsignedTinyInteger('scan_attempts')->default(0)->after('scan_engine');
            $t->timestamp('scanned_at')->nullable()->after('scan_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('cored_requirement_attachments', function (Blueprint $t) {
            $t->dropColumn(['scan_engine', 'scan_attempts', 'scanned_at']);
        });
        Schema::dropIfExists('cored_scan_events');
        Schema::dropIfExists('cored_settings');
    }
};
