<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('rec migrations create the required schema', function () {
    foreach ([
        'user_roles',
        'rec_submitters',
        'protocols',
        'protocol_submissions',
        'protocol_review_cycles',
        'protocol_files',
        'workflow_events',
        'review_assignments',
        'review_submissions',
        'review_issues',
        'completeness_screening_sessions',
        'completeness_screening_items',
        'completeness_screening_item_responses',
        'decisions',
        'decision_documents',
        'protocol_versions',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    foreach ([
        'current_protocol_version_id',
        'current_approved_protocol_version_id',
        'current_review_cycle_id',
    ] as $column) {
        expect(Schema::hasColumn('protocols', $column))->toBeTrue();
    }

    foreach ([
        'previous_protocol_submission_id',
        'protocol_version_id',
        'protocol_version_number',
        'status',
        'closed_at',
    ] as $column) {
        expect(Schema::hasColumn('protocol_submissions', $column))->toBeTrue();
    }

    foreach ([
        'protocol_version_id',
        'protocol_review_cycle_id',
        'folder_type',
        'document_type',
        'version_label',
        'status',
    ] as $column) {
        expect(Schema::hasColumn('protocol_files', $column))->toBeTrue();
    }
});

test('rec migration uses mysql safe names for long screening indexes', function () {
    $migration = file_get_contents(database_path('migrations/2026_06_04_102643_create_rec_tables.php'));

    expect($migration)
        ->toContain('screening_sessions_protocol_submission_unique')
        ->toContain('screening_items_session_type_key_unique')
        ->not->toContain('completeness_screening_sessions_protocol_id_protocol_submission_id_unique')
        ->not->toContain('completeness_screening_items_completeness_screening_session_id_foreign');
});
