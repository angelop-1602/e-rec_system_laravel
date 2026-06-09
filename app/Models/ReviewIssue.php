<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewIssue extends Model
{
    protected $fillable = [
        'review_submission_id',
        'issue',
        'evidence',
        'required_action',
        'sort_order',
    ];

    /**
     * @return BelongsTo<ReviewSubmission, $this>
     */
    public function reviewSubmission(): BelongsTo
    {
        return $this->belongsTo(ReviewSubmission::class);
    }
}
