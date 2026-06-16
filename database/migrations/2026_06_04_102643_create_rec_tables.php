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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createTableIfMissing('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestamps();

            $table->unique(['user_id', 'role']);
            $table->index('role');
        });

        $this->createTableIfMissing('rec_submitters', function (Blueprint $table) {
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

        $this->createTableIfMissing('protocols', function (Blueprint $table) {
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

        $this->createTableIfMissing('protocol_submissions', function (Blueprint $table) {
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

        $this->createTableIfMissing('protocol_files', function (Blueprint $table) {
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

        $this->createTableIfMissing('workflow_events', function (Blueprint $table) {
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

        $this->createTableIfMissing('review_assignments', function (Blueprint $table) {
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

        $this->createTableIfMissing('review_submissions', function (Blueprint $table) {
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

        $this->createTableIfMissing('review_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_submission_id')->constrained()->cascadeOnDelete();
            $table->text('issue');
            $table->text('evidence');
            $table->text('required_action');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $createdCompletenessScreeningSessions = $this->createTableIfMissing('completeness_screening_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->constrained('protocol_submissions')->cascadeOnDelete();
            $table->text('summary_note')->nullable();
            $table->foreignId('screened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['protocol_id', 'protocol_submission_id'], 'screening_sessions_protocol_submission_unique');
        });

        if (! $createdCompletenessScreeningSessions) {
            $this->repairCompletenessScreeningSessionsTable();
        }

        $createdCompletenessScreeningItems = $this->createTableIfMissing('completeness_screening_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('completeness_screening_session_id');
            $table->foreignId('protocol_id');
            $table->foreignId('protocol_submission_id');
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
            $table->foreign('completeness_screening_session_id', 'screening_items_session_fk')->references('id')->on('completeness_screening_sessions')->cascadeOnDelete();
            $table->foreign('protocol_id', 'screening_items_protocol_fk')->references('id')->on('protocols')->cascadeOnDelete();
            $table->foreign('protocol_submission_id', 'screening_items_submission_fk')->references('id')->on('protocol_submissions')->cascadeOnDelete();
        });

        if (! $createdCompletenessScreeningItems) {
            $this->repairCompletenessScreeningItemsTable();
        }

        $this->createTableIfMissing('completeness_screening_item_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('completeness_screening_item_id');
            $table->foreignId('protocol_id');
            $table->foreignId('protocol_submission_id');
            $table->foreignId('responded_by_rec_submitter_id')->nullable();
            $table->text('pi_response_note');
            $table->timestamps();

            $table->unique('completeness_screening_item_id', 'screening_item_responses_item_unique');
            $table->foreign('completeness_screening_item_id', 'screening_responses_item_fk')->references('id')->on('completeness_screening_items')->cascadeOnDelete();
            $table->foreign('protocol_id', 'screening_responses_protocol_fk')->references('id')->on('protocols')->cascadeOnDelete();
            $table->foreign('protocol_submission_id', 'screening_responses_submission_fk')->references('id')->on('protocol_submissions')->cascadeOnDelete();
            $table->foreign('responded_by_rec_submitter_id', 'screening_responses_submitter_fk')->references('id')->on('rec_submitters')->nullOnDelete();
        });

        $this->createTableIfMissing('decisions', function (Blueprint $table) {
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

        $this->createTableIfMissing('decision_documents', function (Blueprint $table) {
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

    private function createTableIfMissing(string $tableName, Closure $callback): bool
    {
        if (Schema::hasTable($tableName)) {
            return false;
        }

        Schema::create($tableName, $callback);

        return true;
    }

    private function repairCompletenessScreeningSessionsTable(): void
    {
        if (! Schema::hasTable('completeness_screening_sessions')) {
            return;
        }

        $this->addIndexIfMissing('completeness_screening_sessions', 'screening_sessions_protocol_submission_unique', function (Blueprint $table) {
            $table->unique(['protocol_id', 'protocol_submission_id'], 'screening_sessions_protocol_submission_unique');
        });
    }

    private function repairCompletenessScreeningItemsTable(): void
    {
        if (! Schema::hasTable('completeness_screening_items')) {
            return;
        }

        $this->addIndexIfMissing('completeness_screening_items', 'completeness_screening_items_status_index', function (Blueprint $table) {
            $table->index('status');
        });

        $this->addIndexIfMissing('completeness_screening_items', 'screening_items_session_type_key_unique', function (Blueprint $table) {
            $table->unique(['completeness_screening_session_id', 'item_type', 'item_key'], 'screening_items_session_type_key_unique');
        });

        $this->addForeignKeyIfMissing('completeness_screening_items', 'screening_items_session_fk', function (Blueprint $table) {
            $table->foreign('completeness_screening_session_id', 'screening_items_session_fk')->references('id')->on('completeness_screening_sessions')->cascadeOnDelete();
        });

        $this->addForeignKeyIfMissing('completeness_screening_items', 'screening_items_protocol_fk', function (Blueprint $table) {
            $table->foreign('protocol_id', 'screening_items_protocol_fk')->references('id')->on('protocols')->cascadeOnDelete();
        });

        $this->addForeignKeyIfMissing('completeness_screening_items', 'screening_items_submission_fk', function (Blueprint $table) {
            $table->foreign('protocol_submission_id', 'screening_items_submission_fk')->references('id')->on('protocol_submissions')->cascadeOnDelete();
        });
    }

    private function addIndexIfMissing(string $tableName, string $indexName, Closure $callback): void
    {
        if ($this->indexExists($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, $callback);
    }

    private function addForeignKeyIfMissing(string $tableName, string $constraintName, Closure $callback): void
    {
        if ($this->foreignKeyExists($tableName, $constraintName)) {
            return;
        }

        Schema::table($tableName, $callback);
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        return DB::selectOne(
            'select 1 from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ? limit 1',
            [$tableName, $indexName],
        ) !== null;
    }

    private function foreignKeyExists(string $tableName, string $constraintName): bool
    {
        return DB::selectOne(
            'select 1 from information_schema.table_constraints where constraint_schema = database() and table_name = ? and constraint_name = ? and constraint_type = ? limit 1',
            [$tableName, $constraintName, 'FOREIGN KEY'],
        ) !== null;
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
