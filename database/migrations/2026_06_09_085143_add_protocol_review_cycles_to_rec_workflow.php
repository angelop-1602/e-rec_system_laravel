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
        Schema::create('protocol_review_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id');
            $table->foreignId('protocol_submission_id');
            $table->foreignId('protocol_version_id')->nullable();
            $table->unsignedInteger('cycle_number');
            $table->string('submission_kind')->index();
            $table->string('review_route')->nullable()->index();
            $table->string('status')->default('pending_email_verification')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->date('meeting_date')->nullable();
            $table->date('decision_due_at')->nullable();
            $table->timestamp('notification_sent_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['protocol_id', 'cycle_number'], 'review_cycles_protocol_cycle_unique');
            $table->unique('protocol_submission_id', 'review_cycles_submission_unique');
            $table->index(['status', 'due_at'], 'review_cycles_status_due_index');
            $table->foreign('protocol_id', 'review_cycles_protocol_fk')->references('id')->on('protocols')->cascadeOnDelete();
            $table->foreign('protocol_submission_id', 'review_cycles_submission_fk')->references('id')->on('protocol_submissions')->cascadeOnDelete();
            $table->foreign('protocol_version_id', 'review_cycles_version_fk')->references('id')->on('protocol_versions')->nullOnDelete();
        });

        Schema::table('protocols', function (Blueprint $table) {
            $table->foreignId('current_review_cycle_id')->nullable()->after('current_submission_id');
            $table->foreign('current_review_cycle_id', 'protocols_current_review_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
        });

        Schema::table('protocol_files', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_version_id');
            $table->foreign('protocol_review_cycle_id', 'protocol_files_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->index('protocol_review_cycle_id', 'protocol_files_cycle_index');
        });

        Schema::table('completeness_screening_sessions', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_submission_id');
            $table->foreign('protocol_review_cycle_id', 'screening_sessions_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->unique('protocol_review_cycle_id', 'screening_sessions_cycle_unique');
        });

        Schema::table('completeness_screening_items', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_submission_id');
            $table->foreign('protocol_review_cycle_id', 'screening_items_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->index('protocol_review_cycle_id', 'screening_items_cycle_index');
        });

        Schema::table('completeness_screening_item_responses', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_submission_id');
            $table->foreign('protocol_review_cycle_id', 'screening_responses_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->index('protocol_review_cycle_id', 'screening_responses_cycle_index');
        });

        Schema::table('review_assignments', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_id');
            $table->foreign('protocol_review_cycle_id', 'review_assignments_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->unique(['protocol_review_cycle_id', 'reviewer_id'], 'review_assignments_cycle_reviewer_unique');
        });

        Schema::table('review_submissions', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('review_assignment_id');
            $table->foreign('protocol_review_cycle_id', 'review_submissions_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->index('protocol_review_cycle_id', 'review_submissions_cycle_index');
        });

        Schema::table('decisions', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_id');
            $table->foreign('protocol_review_cycle_id', 'decisions_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->unique('protocol_review_cycle_id', 'decisions_cycle_unique');
        });

        Schema::table('decision_documents', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('decision_id');
            $table->foreign('protocol_review_cycle_id', 'decision_documents_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->index('protocol_review_cycle_id', 'decision_documents_cycle_index');
        });

        Schema::table('workflow_events', function (Blueprint $table) {
            $table->foreignId('protocol_review_cycle_id')->nullable()->after('protocol_id');
            $table->foreign('protocol_review_cycle_id', 'workflow_events_cycle_fk')->references('id')->on('protocol_review_cycles')->nullOnDelete();
            $table->index('protocol_review_cycle_id', 'workflow_events_cycle_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workflow_events', function (Blueprint $table) {
            $table->dropForeign('workflow_events_cycle_fk');
            $table->dropIndex('workflow_events_cycle_index');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('decision_documents', function (Blueprint $table) {
            $table->dropForeign('decision_documents_cycle_fk');
            $table->dropIndex('decision_documents_cycle_index');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('decisions', function (Blueprint $table) {
            $table->dropForeign('decisions_cycle_fk');
            $table->dropUnique('decisions_cycle_unique');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('review_submissions', function (Blueprint $table) {
            $table->dropForeign('review_submissions_cycle_fk');
            $table->dropIndex('review_submissions_cycle_index');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('review_assignments', function (Blueprint $table) {
            $table->dropForeign('review_assignments_cycle_fk');
            $table->dropUnique('review_assignments_cycle_reviewer_unique');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('completeness_screening_item_responses', function (Blueprint $table) {
            $table->dropForeign('screening_responses_cycle_fk');
            $table->dropIndex('screening_responses_cycle_index');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('completeness_screening_items', function (Blueprint $table) {
            $table->dropForeign('screening_items_cycle_fk');
            $table->dropIndex('screening_items_cycle_index');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('completeness_screening_sessions', function (Blueprint $table) {
            $table->dropForeign('screening_sessions_cycle_fk');
            $table->dropUnique('screening_sessions_cycle_unique');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('protocol_files', function (Blueprint $table) {
            $table->dropForeign('protocol_files_cycle_fk');
            $table->dropIndex('protocol_files_cycle_index');
            $table->dropColumn('protocol_review_cycle_id');
        });

        Schema::table('protocols', function (Blueprint $table) {
            $table->dropForeign('protocols_current_review_cycle_fk');
            $table->dropColumn('current_review_cycle_id');
        });

        Schema::dropIfExists('protocol_review_cycles');
    }
};
