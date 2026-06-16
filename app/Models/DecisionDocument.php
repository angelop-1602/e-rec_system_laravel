<?php

namespace App\Models;

use App\DecisionDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DecisionDocument extends Model
{
    protected $fillable = [
        'decision_id',
        'protocol_review_cycle_id',
        'protocol_id',
        'document_type',
        'disk',
        'path',
        'payload',
        'generated_by',
        'generated_at',
    ];

    /**
     * @return BelongsTo<Decision, $this>
     */
    public function decision(): BelongsTo
    {
        return $this->belongsTo(Decision::class);
    }

    /**
     * @return BelongsTo<ProtocolReviewCycle, $this>
     */
    public function reviewCycle(): BelongsTo
    {
        return $this->belongsTo(ProtocolReviewCycle::class, 'protocol_review_cycle_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_type' => DecisionDocumentType::class,
            'payload' => 'array',
            'generated_at' => 'datetime',
        ];
    }
}
