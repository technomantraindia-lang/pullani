<?php

namespace App\Models;

use App\Support\CrmFormat;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'invoice_amount' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function applyGstRule(GstRule $rule): void
    {
        $parsed = CrmFormat::parseInvoiceDescription($this->description);
        $meta = CrmFormat::parseInvoiceNotes($this->notes);
        $breakdown = CrmFormat::invoiceTaxBreakdown($this);

        $taxable = $breakdown['base_amount'];
        $gstRate = (float) $rule->rate;
        $gstAmount = round(($taxable * $gstRate) / 100, 2);
        $grandTotal = round($taxable + $gstAmount, 2);

        $gstFields = [
            'taxable_amount' => $taxable,
            'gst_rule_id' => $rule->id,
            'gst_rule_name' => $rule->name,
            'gst_hsn_sac' => $rule->hsn_sac ?? '',
            'gst_rate' => $gstRate,
            'gst_amount' => $gstAmount,
        ];

        $this->update([
            'description' => 'PHINV1:'.json_encode(array_merge($parsed, $gstFields)),
            'notes' => 'PHMETA1:'.json_encode(array_merge($meta, $gstFields)),
            'invoice_amount' => $grandTotal,
        ]);
    }
}
