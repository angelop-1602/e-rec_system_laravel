<?php

namespace App\Models;

use App\ReviewAssignmentStatus;
use App\ReviewKind;
use App\ReviewRoute;
use Database\Factories\ReviewAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReviewAssignment extends Model
{
    /** @use HasFactory<ReviewAssignmentFactory> */
    use HasFactory;

    protected $fillable = [
        'protocol_id',
        'protocol_review_cycle_id',
        'reviewer_id',
        'assigned_by',
        'review_route',
        'review_kind',
        'status',
        'due_at',
        'submitted_at',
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
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * @return HasMany<ReviewSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(ReviewSubmission::class);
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
            'review_kind' => ReviewKind::class,
            'status' => ReviewAssignmentStatus::class,
            'due_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }
}
