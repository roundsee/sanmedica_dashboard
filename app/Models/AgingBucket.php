<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgingBucket extends Model
{
    public const TYPE_AP = 'ap';

    public const TYPE_AR = 'ar';

    protected $fillable = [
        'type',
        'bucket_key',
        'label',
        'color',
        'total',
        'invoice_count',
        'party_count',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'invoice_count' => 'integer',
            'party_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<AgingBucketParty, $this>
     */
    public function parties(): HasMany
    {
        return $this->hasMany(AgingBucketParty::class);
    }

    /**
     * @return HasMany<AgingBucketInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(AgingBucketInvoice::class);
    }
}
