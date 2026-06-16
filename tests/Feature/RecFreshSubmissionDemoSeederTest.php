<?php

use App\Models\CompletenessScreeningSession;
use App\Models\Protocol;
use App\ProtocolReviewCycleStatus;
use App\ProtocolStatus;
use Database\Seeders\RecFreshSubmissionDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('rec');
});

test('fresh submission demo seeder creates unchecked chair-visible protocols', function () {
    $this->seed(RecFreshSubmissionDemoSeeder::class);

    $protocols = Protocol::query()
        ->chairVisible()
        ->whereIn('protocol_code', demoProtocolCodes())
        ->with([
            'currentSubmission',
            'currentProtocolVersion',
            'currentReviewCycle',
            'decisions',
            'files',
            'reviewAssignments',
            'submitter',
        ])
        ->orderBy('protocol_code')
        ->get();

    expect($protocols)->toHaveCount(3)
        ->and(CompletenessScreeningSession::query()->count())->toBe(0);

    foreach ($protocols as $protocol) {
        expect($protocol->status)->toBe(ProtocolStatus::Submitted)
            ->and($protocol->review_route)->toBeNull()
            ->and($protocol->email_verified_at)->not->toBeNull()
            ->and($protocol->currentSubmission)->not->toBeNull()
            ->and($protocol->currentSubmission->submission_kind->value)->toBe('initial')
            ->and($protocol->currentSubmission->submission_number)->toBe(1)
            ->and($protocol->currentSubmission->status->value)->toBe('open')
            ->and($protocol->currentSubmission->payload['riskLevel'])->toBeNull()
            ->and($protocol->currentProtocolVersion)->not->toBeNull()
            ->and($protocol->currentProtocolVersion->version_number)->toBe(1)
            ->and($protocol->currentReviewCycle)->not->toBeNull()
            ->and($protocol->currentReviewCycle->status)->toBe(ProtocolReviewCycleStatus::Submitted)
            ->and($protocol->reviewAssignments)->toHaveCount(0)
            ->and($protocol->decisions)->toHaveCount(0)
            ->and($protocol->files->count())->toBeGreaterThanOrEqual(6)
            ->and($protocol->submitter->tracking_code)->toStartWith('REC-'.now()->format('Y').'-DEMO')
            ->and($protocol->submitter->tracking_pin_hash)->not->toBe('123456')
            ->and(Hash::check('123456', $protocol->submitter->tracking_pin_hash))->toBeTrue();

        foreach ($protocol->files as $file) {
            Storage::disk('rec')->assertExists($file->path);
        }
    }
});

test('fresh submission demo seeder can be rerun without duplicating demo protocols', function () {
    $this->seed(RecFreshSubmissionDemoSeeder::class);
    $this->seed(RecFreshSubmissionDemoSeeder::class);

    expect(Protocol::query()->whereIn('protocol_code', demoProtocolCodes())->count())->toBe(3);
});

/**
 * @return list<string>
 */
function demoProtocolCodes(): array
{
    $year = now()->format('Y');

    return [
        "SPUP_{$year}_9901_SR_NC",
        "SPUP_{$year}_9902_SR_NC",
        "SPUP_{$year}_9903_SR_NC",
    ];
}
