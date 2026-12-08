<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requirements portal: one parent record per submitted brief, its selected services (for filtering),
 * private attachments, the upload sessions that own draft files, and an append-only staff/audit event log.
 * Krayin ids (users, persons, leads) are unsigned int; no foreign keys to Krayin tables so a rollback never touches them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cored_requirement_sessions', function (Blueprint $t) {
            $t->id();
            $t->char('token_hash', 64)->unique();
            $t->char('ip_hash', 64)->nullable();
            $t->unsignedInteger('upload_count')->default(0);
            $t->unsignedBigInteger('upload_bytes')->default(0);
            $t->timestamp('expires_at')->index();
            $t->timestamps();
        });

        Schema::create('cored_requirements', function (Blueprint $t) {
            $t->id();
            $t->string('public_ref', 20)->unique();
            $t->string('request_id', 64)->unique();
            $t->unsignedBigInteger('session_id')->nullable()->index();
            $t->string('schema_version', 20);
            $t->string('notice_version', 60);
            $t->json('services');
            $t->string('primary_service', 24)->nullable();
            $t->boolean('help_me_choose')->default(false);
            $t->string('status', 16)->default('new')->index();
            $t->unsignedInteger('user_id')->nullable()->index();          // owner (CRM user)
            $t->unsignedInteger('person_id')->nullable()->index();
            $t->unsignedInteger('lead_id')->nullable()->index();
            $t->string('contact_name', 120);
            $t->string('contact_email', 254);
            $t->char('email_hash', 64)->index();
            $t->string('company', 140)->nullable();
            $t->json('answers');                                       // immutable client submission (active branch only)
            $t->json('display');                                       // labels/values snapshot at submission time
            $t->json('links')->nullable();
            $t->json('consent');
            $t->unsignedSmallInteger('attachment_count')->default(0);
            $t->timestamp('submitted_at')->index();
            $t->timestamps();
        });

        Schema::create('cored_requirement_services', function (Blueprint $t) {
            $t->unsignedBigInteger('requirement_id');
            $t->string('service', 24)->index();
            $t->boolean('is_primary')->default(false);
            $t->primary(['requirement_id', 'service']);
        });

        Schema::create('cored_requirement_attachments', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->unsignedBigInteger('session_id')->index();
            $t->unsignedBigInteger('requirement_id')->nullable()->index();
            $t->string('category', 16);
            $t->string('service', 24)->nullable();
            $t->string('kind', 8);                                      // image | video | pdf
            $t->string('display_name', 160);
            $t->string('declared_mime', 80)->nullable();
            $t->string('detected_mime', 80)->nullable();
            $t->unsignedBigInteger('expected_bytes');
            $t->unsignedBigInteger('bytes')->default(0);
            $t->unsignedInteger('chunks_received')->default(0);
            $t->char('sha256', 64)->nullable();
            $t->string('storage_key', 200)->nullable();                // relative to the private requirements directory
            $t->string('preview_key', 200)->nullable();                // re-encoded image derivative (images only)
            $t->string('state', 16)->default('uploading')->index();   // uploading|pending_review|available|rejected|removed|expired
            $t->string('state_reason', 80)->nullable();
            $t->unsignedInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('cored_requirement_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('requirement_id')->index();
            $t->unsignedInteger('user_id')->nullable();
            $t->string('type', 24);                                     // submitted|status|assigned|note|attachment_review|download|alert
            $t->json('data')->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cored_requirement_events');
        Schema::dropIfExists('cored_requirement_attachments');
        Schema::dropIfExists('cored_requirement_services');
        Schema::dropIfExists('cored_requirements');
        Schema::dropIfExists('cored_requirement_sessions');
    }
};
