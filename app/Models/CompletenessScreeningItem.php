<?php

namespace App\Models;

use App\CompletenessScreeningItemStatus;
use App\CompletenessScreeningItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CompletenessScreeningItem extends Model
{
    protected $fillable = [
        'completeness_screening_session_id',
        'protocol_id',
        'protocol_submission_id',
        'protocol_review_cycle_id',
        'item_type',
        'item_key',
        'section_key',
        'label_snapshot',
        'sort_order',
        'status',
        'chair_note',
        'value_snapshot',
    ];

    /**
     * @return BelongsTo<CompletenessScreeningSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(CompletenessScreeningSession::class, 'completeness_screening_session_id');
    }

    /**
     * @return BelongsTo<ProtocolReviewCycle, $this>
     */
    public function reviewCycle(): BelongsTo
    {
        return $this->belongsTo(ProtocolReviewCycle::class, 'protocol_review_cycle_id');
    }

    /**
     * @return HasOne<CompletenessScreeningItemResponse, $this>
     */
    public function response(): HasOne
    {
        return $this->hasOne(CompletenessScreeningItemResponse::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_type' => CompletenessScreeningItemType::class,
            'status' => CompletenessScreeningItemStatus::class,
            'value_snapshot' => 'array',
        ];
    }
}
