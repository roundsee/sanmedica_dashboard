<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgingBucketInvoice extends Model
{
    protected $fillable = [
        'aging_bucket_id',
        'party_name',
        'invoice_no',
        'invoice_date',
        'due_date',
        'overdue_days',
        'age_days',
        'balance',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'overdue_days' => 'integer',
            'age_days' => 'integer',
            'balance' => 'decimal:2',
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
