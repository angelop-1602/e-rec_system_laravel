<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompletenessScreeningSession extends Model
{
    protected $fillable = [
        'protocol_id',
        'protocol_submission_id',
        'summary_note',
        'screened_by',
    ];

    /**
     * @return BelongsTo<Protocol, $this>
     */
    public function protocol(): BelongsTo
    {
        return $this->belongsTo(Protocol::class);
    }

    /**
     * @return HasMany<CompletenessScreeningItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CompletenessScreeningItem::class);
    }
}
