<?php

namespace App\Models;

use App\ProtocolStatus;
use App\ReviewRoute;
use Database\Factories\ProtocolFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Protocol extends Model
{
    /** @use HasFactory<ProtocolFactory> */
    use HasFactory;

    protected $fillable = [
        'rec_submitter_id',
        'protocol_code',
        'title',
        'short_title',
        'status',
        'review_route',
        'current_submission_id',
        'current_review_cycle_id',
        'current_protocol_version_id',
        'current_approved_protocol_version_id',
        'involves_human_participants',
        'is_animal_study',
        'submitted_at',
        'email_verified_at',
        'decision_at',
        'archived_at',
    ];

    /**
     * @return BelongsTo<RecSubmitter, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(RecSubmitter::class, 'rec_submitter_id');
    }

    /**
     * @return BelongsTo<ProtocolSubmission, $this>
     */
    public function currentSubmission(): BelongsTo
    {
        return $this->belongsTo(ProtocolSubmission::class, 'current_submission_id');
    }

    /**
     * @return BelongsTo<ProtocolReviewCycle, $this>
     */
    public function currentReviewCycle(): BelongsTo
    {
        return $this->belongsTo(ProtocolReviewCycle::class, 'current_review_cycle_id');
    }

    /**
     * @return BelongsTo<ProtocolVersion, $this>
     */
    public function currentProtocolVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class, 'current_protocol_version_id');
    }

    /**
     * @return BelongsTo<ProtocolVersion, $this>
     */
    public function currentApprovedProtocolVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class, 'current_approved_protocol_version_id');
    }

    /**
     * @return HasMany<ProtocolSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(ProtocolSubmission::class);
    }

    /**
     * @return HasMany<ProtocolVersion, $this>
     */
    public function protocolVersions(): HasMany
    {
        return $this->hasMany(ProtocolVersion::class);
    }

    /**
     * @return HasMany<ProtocolReviewCycle, $this>
     */
    public function reviewCycles(): HasMany
    {
        return $this->hasMany(ProtocolReviewCycle::class);
    }

    /**
     * @return HasMany<ProtocolFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProtocolFile::class);
    }

    /**
     * @return HasMany<WorkflowEvent, $this>
     */
    public function workflowEvents(): HasMany
    {
        return $this->hasMany(WorkflowEvent::class);
    }

    /**
     * @return HasMany<ReviewAssignment, $this>
     */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class);
    }

    /**
     * @return HasMany<Decision, $this>
     */
    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class);
    }

    /**
     * @param  Builder<Protocol>  $query
     * @return Builder<Protocol>
     */
    public function scopeChairVisible(Builder $query): Builder
    {
        return $query
            ->whereNotNull('email_verified_at')
            ->where('status', '!=', ProtocolStatus::PendingEmailVerification->value);
    }

    public function needsSubmitterAction(): bool
    {
        return in_array($this->status, [
            ProtocolStatus::AwaitingMissingRequirements,
            ProtocolStatus::RevisionsRequiredMinor,
            ProtocolStatus::RevisionsRequiredMajor,
        ], true);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function recordEvent(string $eventType, ProtocolStatus|string $toStatus, ?string $notes = null, ProtocolStatus|string|null $fromStatus = null, array $metadata = []): WorkflowEvent
    {
        return $this->workflowEvents()->create([
            'protocol_review_cycle_id' => $this->current_review_cycle_id,
            'event_type' => $eventType,
            'from_status' => $fromStatus instanceof ProtocolStatus ? $fromStatus->value : $fromStatus,
            'to_status' => $toStatus instanceof ProtocolStatus ? $toStatus->value : $toStatus,
            'notes' => $notes,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProtocolStatus::class,
            'review_route' => ReviewRoute::class,
            'involves_human_participants' => 'boolean',
            'is_animal_study' => 'boolean',
            'submitted_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'decision_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
