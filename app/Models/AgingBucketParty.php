<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgingBucketParty extends Model
{
    protected $fillable = [
        'aging_bucket_id',
        'name',
        'invoice_count',
        'total',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_count' => 'integer',
            'total' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AgingBucket, $this>
     */
    public function bucket(): BelongsTo
    {
        return $this->belongsTo(AgingBucket::class, 'aging_bucket_id');
    }
}
