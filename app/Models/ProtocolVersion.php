<?php

namespace App\Models;

use App\ProtocolVersionStatus;
use Database\Factories\ProtocolVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProtocolVersion extends Model
{
    /** @use HasFactory<ProtocolVersionFactory> */
    use HasFactory;

    protected $fillable = [
        'protocol_id',
        'protocol_submission_id',
        'version_number',
        'previous_protocol_version_id',
        'next_protocol_version_id',
        'status',
        'approved_at',
        'metadata',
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
    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class, 'previous_protocol_version_id');
    }

    /**
     * @return BelongsTo<ProtocolVersion, $this>
     */
    public function nextVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class, 'next_protocol_version_id');
    }

    public function label(): string
    {
        return 'V'.$this->version_number;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProtocolVersionStatus::class,
            'approved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
