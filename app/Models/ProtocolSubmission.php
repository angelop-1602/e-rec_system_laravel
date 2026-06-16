<?php

namespace App\Models;

use App\ProtocolSubmissionStatus;
use App\SubmissionKind;
use Database\Factories\ProtocolSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProtocolSubmission extends Model
{
    /** @use HasFactory<ProtocolSubmissionFactory> */
    use HasFactory;

    protected $fillable = [
        'protocol_id',
        'previous_protocol_submission_id',
        'protocol_version_id',
        'submission_kind',
        'submission_number',
        'protocol_version_number',
        'status',
        'payload',
        'submitted_by_rec_submitter_id',
        'submitted_by_user_id',
        'submitted_at',
        'closed_at',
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
    public function previousSubmission(): BelongsTo
    {
        return $this->belongsTo(ProtocolSubmission::class, 'previous_protocol_submission_id');
    }

    /**
     * @return BelongsTo<ProtocolVersion, $this>
     */
    public function protocolVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class);
    }

    /**
     * @return HasOne<ProtocolReviewCycle, $this>
     */
    public function reviewCycle(): HasOne
    {
        return $this->hasOne(ProtocolReviewCycle::class);
    }

    /**
     * @return BelongsTo<RecSubmitter, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(RecSubmitter::class, 'submitted_by_rec_submitter_id');
    }

    /**
     * @return HasMany<ProtocolFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProtocolFile::class);
    }

    /**
     * @return HasOne<CompletenessScreeningSession, $this>
     */
    public function screeningSession(): HasOne
    {
        return $this->hasOne(CompletenessScreeningSession::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submission_kind' => SubmissionKind::class,
            'status' => ProtocolSubmissionStatus::class,
            'payload' => 'array',
            'submitted_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}
