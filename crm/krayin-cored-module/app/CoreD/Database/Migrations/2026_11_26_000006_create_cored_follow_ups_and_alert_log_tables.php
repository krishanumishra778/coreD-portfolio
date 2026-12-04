<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One automatic follow-up per lead. The unique lead_id is what makes a retry unable to create a second task.
        Schema::create('cored_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('lead_id')->unique();
            $table->unsignedInteger('person_id')->nullable();
            $table->unsignedInteger('activity_id')->nullable()->index();
            $table->string('kind', 24);                  // contact | quote | faq_chatbot | booking
            $table->string('source_name', 80);
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // Every alert attempt per channel. Unique (event, ref, channel): a retry or a re-run can never alert twice,
        // and a failed channel stays visible (status/error/attempts) instead of vanishing.
        Schema::create('cored_alert_log', function (Blueprint $table) {
            $table->id();
            $table->string('event', 24);                 // enquiry | appointment | follow_up_due | follow_up_overdue
            $table->unsignedBigInteger('ref_id');        // intake event id | appointment id | follow-up id
            $table->string('channel', 8);                // bell | email
            $table->string('status', 10)->default('pending'); // pending | sent | failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('error', 160)->nullable();
            $table->json('payload')->nullable();         // what to (re)send; no secrets
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['event', 'ref_id', 'channel']);
            $table->index(['status', 'last_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cored_alert_log');
        Schema::dropIfExists('cored_follow_ups');
    }
};
