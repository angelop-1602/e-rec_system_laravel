<?php

namespace App\Models;

use App\DecisionResult;
use App\ReviewRoute;
use Database\Factories\DecisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Decision extends Model
{
    /** @use HasFactory<DecisionFactory> */
    use HasFactory;

    protected $fillable = [
        'protocol_id',
        'protocol_review_cycle_id',
        'protocol_submission_id',
        'review_route',
        'decision_result',
        'decided_by',
        'meeting_date',
        'decision_date',
        'summary',
        'payload',
        'issued_at',
    ];

    /**
     * @return BelongsTo<Protocol, $this>
     */
    public function protocol(): BelongsTo
    {
        return $this->belongsTo(Protocol::class);
    }

    /**
     * @return BelongsTo<ProtocolReviewCycle, $this>
     */
    public function reviewCycle(): BelongsTo
    {
        return $this->belongsTo(ProtocolReviewCycle::class, 'protocol_review_cycle_id');
    }

    /**
     * @return BelongsTo<ProtocolSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(ProtocolSubmission::class, 'protocol_submission_id');
    }

    /**
     * @return HasMany<DecisionDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(DecisionDocument::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'review_route' => ReviewRoute::class,
            'decision_result' => DecisionResult::class,
            'meeting_date' => 'date',
            'decision_date' => 'date',
            'payload' => 'array',
            'issued_at' => 'datetime',
        ];
    }
}
