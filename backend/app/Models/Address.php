<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'customer_id',
        'label',
        'is_primary',
        'line1',
        'line2',
        'line3',
        'city',
        'region',
        'postcode',
        'country_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'label' => 'encrypted',
            'line1' => 'encrypted',
            'line2' => 'encrypted',
            'line3' => 'encrypted',
            'city' => 'encrypted',
            'region' => 'encrypted',
            'postcode' => 'encrypted',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
