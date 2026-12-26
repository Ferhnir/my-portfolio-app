<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompletedTask extends Model
{
    protected $fillable = [
        'customer_id',
        'title',
        'description',
        'notes',
        'minutes',
        'hourly_rate',
        'currency',
        'is_complete',
        'completed_on',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'description' => 'encrypted',
            'notes' => 'encrypted',
            'minutes' => 'integer',
            'hourly_rate' => 'decimal:2',
            'is_complete' => 'boolean',
            'completed_on' => 'date',
        ];
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function value(): ?string
    {
        if ($this->hourly_rate === null || $this->minutes === null) {
            return null;
        }

        return bcdiv(bcmul((string) $this->minutes, (string) $this->hourly_rate, 2), '60', 2);
    }

    public function paidAmount(): string
    {
        return $this->paymentAllocations->reduce(
            fn (string $total, PaymentAllocation $allocation) => bcadd($total, (string) $allocation->amount, 2),
            '0.00',
        );
    }

    public function paymentStatus(): ?string
    {
        $value = $this->value();

        if ($value === null) {
            return null;
        }

        $paid = $this->paidAmount();

        if (bccomp($paid, '0.00', 2) !== 1) {
            return 'unpaid';
        }

        if (bccomp($paid, $value, 2) !== -1) {
            return 'paid';
        }

        return 'partial';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
