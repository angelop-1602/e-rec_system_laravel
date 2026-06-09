<?php

use App\CompletenessScreeningItemStatus;
use App\CompletenessScreeningItemType;
use App\DecisionDocumentType;
use App\ProtocolFileCategory;
use App\ProtocolStatus;
use App\ReviewAssignmentStatus;
use App\ReviewKind;
use App\ReviewRoute;
use App\SubmissionKind;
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
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestamps();

            $table->unique(['user_id', 'role']);
            $table->index('role');
        });

        Schema::create('rec_submitters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('contact_number', 80);
            $table->string('institution')->nullable();
            $table->string('department')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('tracking_code')->nullable()->unique();
            $table->string('tracking_pin_hash')->nullable();
            $table->timestamp('tracking_credentials_generated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('protocols', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rec_submitter_id')->constrained()->restrictOnDelete();
            $table->string('protocol_code')->nullable()->unique();
            $table->string('title')->default('Untitled protocol');
            $table->string('short_title')->nullable();
            $table->string('status')->default(ProtocolStatus::PendingEmailVerification->value)->index();
            $table->string('review_route')->nullable()->index();
            $table->unsignedBigInteger('current_submission_id')->nullable();
            $table->boolean('involves_human_participants')->nullable();
            $table->boolean('is_animal_study')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('decision_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('rec_submitter_id');
        });

        Schema::create('protocol_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->string('submission_kind')->default(SubmissionKind::Initial->value)->index();
            $table->unsignedInteger('submission_number');
            $table->json('payload');
            $table->foreignId('submitted_by_rec_submitter_id')->nullable()->constrained('rec_submitters')->nullOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['protocol_id', 'submission_number']);
            $table->index('submitted_by_rec_submitter_id');
        });

        Schema::create('protocol_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk')->default('rec');
            $table->string('path', 500)->unique();
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('category')->default(ProtocolFileCategory::Other->value);
            $table->string('slot_key')->nullable();
            $table->foreignId('uploaded_by_rec_submitter_id')->nullable()->constrained('rec_submitters')->nullOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('protocol_submission_id');
            $table->index('category');
        });

        Schema::create('workflow_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->string('actor_type')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('event_type');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['actor_type', 'actor_id']);
            $table->index('event_type');
        });

        Schema::create('review_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_route')->default(ReviewRoute::Expedited->value);
            $table->string('review_kind')->default(ReviewKind::Form06BHuman->value);
            $table->string('status')->default(ReviewAssignmentStatus::Assigned->value)->index();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['protocol_id', 'reviewer_id']);
        });

        Schema::create('review_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_assignment_id')->constrained('review_assignments')->cascadeOnDelete();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('recommendation')->nullable();
            $table->json('payload');
            $table->boolean('is_final')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['protocol_id', 'reviewer_id']);
        });

        Schema::create('review_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_submission_id')->constrained()->cascadeOnDelete();
            $table->text('issue');
            $table->text('evidence');
            $table->text('required_action');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('completeness_screening_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->constrained('protocol_submissions')->cascadeOnDelete();
            $table->text('summary_note')->nullable();
            $table->foreignId('screened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['protocol_id', 'protocol_submission_id']);
        });

        Schema::create('completeness_screening_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('completeness_screening_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->constrained('protocol_submissions')->cascadeOnDelete();
            $table->string('item_type')->default(CompletenessScreeningItemType::Field->value);
            $table->string('item_key');
            $table->string('section_key');
            $table->string('label_snapshot');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default(CompletenessScreeningItemStatus::Accepted->value)->index();
            $table->text('chair_note')->nullable();
            $table->json('value_snapshot')->nullable();
            $table->timestamps();

            $table->unique(['completeness_screening_session_id', 'item_type', 'item_key'], 'screening_items_session_type_key_unique');
        });

        Schema::create('completeness_screening_item_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('completeness_screening_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->constrained('protocol_submissions')->cascadeOnDelete();
            $table->foreignId('responded_by_rec_submitter_id')->nullable()->constrained('rec_submitters')->nullOnDelete();
            $table->text('pi_response_note');
            $table->timestamps();

            $table->unique('completeness_screening_item_id', 'screening_item_responses_item_unique');
        });

        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->constrained('protocol_submissions')->cascadeOnDelete();
            $table->string('review_route');
            $table->string('decision_result')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('meeting_date')->nullable();
            $table->date('decision_date');
            $table->text('summary')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();

            $table->unique(['protocol_id', 'protocol_submission_id']);
        });

        Schema::create('decision_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->string('document_type')->default(DecisionDocumentType::Form08BDecisionNotice->value);
            $table->string('disk')->default('rec');
            $table->string('path', 500)->nullable()->unique();
            $table->json('payload')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['decision_id', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('decision_documents');
        Schema::dropIfExists('decisions');
        Schema::dropIfExists('completeness_screening_item_responses');
        Schema::dropIfExists('completeness_screening_items');
        Schema::dropIfExists('completeness_screening_sessions');
        Schema::dropIfExists('review_issues');
        Schema::dropIfExists('review_submissions');
        Schema::dropIfExists('review_assignments');
        Schema::dropIfExists('workflow_events');
        Schema::dropIfExists('protocol_files');
        Schema::dropIfExists('protocol_submissions');
        Schema::dropIfExists('protocols');
        Schema::dropIfExists('rec_submitters');
        Schema::dropIfExists('user_roles');
    }
};
