<?php

namespace App\Models;

use App\ProtocolReviewCycleStatus;
use App\ReviewRoute;
use App\SubmissionKind;
use Database\Factories\ProtocolReviewCycleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ProtocolReviewCycle extends Model
{
    /** @use HasFactory<ProtocolReviewCycleFactory> */
    use HasFactory;

    protected $fillable = [
        'protocol_id',
        'protocol_submission_id',
        'protocol_version_id',
        'cycle_number',
        'submission_kind',
        'review_route',
        'status',
        'started_at',
        'completed_at',
        'due_at',
        'meeting_date',
        'decision_due_at',
        'notification_sent_at',
        'closed_at',
        'metadata',
    ];

    /**
     * @return BelongsTo<Protocol, $this>
     */
    public function protocol(): BelongsTo
    {
        return $this->belongsTo(Protocol::class);
    }

    /**
     * @return BelongsTo<ProtocolSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(ProtocolSubmission::class, 'protocol_submission_id');
    }

    /**
     * @return BelongsTo<ProtocolVersion, $this>
     */
    public function protocolVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class);
    }

    /**
     * @return HasMany<ProtocolFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProtocolFile::class);
    }

    /**
     * @return HasMany<ReviewAssignment, $this>
     */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class);
    }

    /**
     * @return HasMany<ReviewSubmission, $this>
     */
    public function reviewSubmissions(): HasMany
    {
        return $this->hasMany(ReviewSubmission::class);
    }

    /**
     * @return HasOne<CompletenessScreeningSession, $this>
     */
    public function screeningSession(): HasOne
    {
        return $this->hasOne(CompletenessScreeningSession::class);
    }

    /**
     * @return HasOne<Decision, $this>
     */
    public function decision(): HasOne
    {
        return $this->hasOne(Decision::class);
    }

    /**
     * @return HasMany<DecisionDocument, $this>
     */
    public function decisionDocuments(): HasMany
    {
        return $this->hasMany(DecisionDocument::class);
    }

    /**
     * @return HasMany<WorkflowEvent, $this>
     */
    public function workflowEvents(): HasMany
    {
        return $this->hasMany(WorkflowEvent::class);
    }

    public function label(): string
    {
        return 'Cycle '.$this->cycle_number.' - '.Str::of($this->submission_kind->value)->replace('_', ' ')->title()->toString();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submission_kind' => SubmissionKind::class,
            'review_route' => ReviewRoute::class,
            'status' => ProtocolReviewCycleStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'due_at' => 'datetime',
            'meeting_date' => 'date',
            'decision_due_at' => 'date',
            'notification_sent_at' => 'datetime',
            'closed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
