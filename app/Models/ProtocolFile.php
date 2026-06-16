<?php

namespace App\Models;

use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolFileStatus;
use Database\Factories\ProtocolFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProtocolFile extends Model
{
    /** @use HasFactory<ProtocolFileFactory> */
    use HasFactory;

    protected $fillable = [
        'protocol_id',
        'protocol_submission_id',
        'protocol_version_id',
        'protocol_review_cycle_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'category',
        'folder_type',
        'slot_key',
        'document_type',
        'version_label',
        'status',
        'uploaded_by_rec_submitter_id',
        'uploaded_by_user_id',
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
            'category' => ProtocolFileCategory::class,
            'folder_type' => ProtocolFileFolder::class,
            'status' => ProtocolFileStatus::class,
        ];
    }
}
