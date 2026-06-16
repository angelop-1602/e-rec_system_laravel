<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompletenessScreeningItemResponse extends Model
{
    protected $fillable = [
        'completeness_screening_item_id',
        'protocol_id',
        'protocol_submission_id',
        'protocol_review_cycle_id',
        'responded_by_rec_submitter_id',
        'pi_response_note',
    ];

    /**
     * @return BelongsTo<CompletenessScreeningItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(CompletenessScreeningItem::class, 'completeness_screening_item_id');
    }

    /**
     * @return BelongsTo<ProtocolReviewCycle, $this>
     */
    public function reviewCycle(): BelongsTo
    {
        return $this->belongsTo(ProtocolReviewCycle::class, 'protocol_review_cycle_id');
    }
}
