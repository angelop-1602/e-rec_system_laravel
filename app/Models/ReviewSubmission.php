<?php

namespace App\Models;

use App\DecisionResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReviewSubmission extends Model
{
    protected $fillable = [
        'review_assignment_id',
        'protocol_review_cycle_id',
        'protocol_id',
        'reviewer_id',
        'recommendation',
        'payload',
        'is_final',
        'submitted_at',
    ];

    /**
     * @return BelongsTo<ReviewAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ReviewAssignment::class, 'review_assignment_id');
    }

    /**
     * @return BelongsTo<ProtocolReviewCycle, $this>
     */
    public function reviewCycle(): BelongsTo
    {
        return $this->belongsTo(ProtocolReviewCycle::class, 'protocol_review_cycle_id');
    }

    /**
     * @return HasMany<ReviewIssue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(ReviewIssue::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recommendation' => DecisionResult::class,
            'payload' => 'array',
            'is_final' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }
}
