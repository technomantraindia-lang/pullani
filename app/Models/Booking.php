<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'passenger_count' => 'integer',
            'total_amount' => 'float',
            'discount' => 'float',
            'final_amount' => 'float',
            'amount_received' => 'float',
            'balance_amount' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Booking $booking): void {
            $total = (float) ($booking->total_amount ?? 0);
            $discount = (float) ($booking->discount ?? 0);
            $received = (float) ($booking->amount_received ?? 0);

            $booking->final_amount = max(0, $total - $discount);
            $booking->balance_amount = max(0, $booking->final_amount - $received);
        });
    }

    public function recalculatePayments(): void
    {
        $received = (float) $this->payments()->sum('amount');
        $this->amount_received = $received;
        $this->save();
    }

    public function referenceLabel(): string
    {
        return $this->booking_reference ?: substr((string) $this->id, 0, 8);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function vendorTransactions(): HasMany
    {
        return $this->hasMany(VendorTransaction::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
