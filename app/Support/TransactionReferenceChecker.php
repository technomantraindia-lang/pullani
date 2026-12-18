<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\VendorTransaction;
use Illuminate\Validation\ValidationException;

class TransactionReferenceChecker
{
    public const DUPLICATE_MESSAGE = 'This Transaction Reference number is already used. Please change it.';

    /**
     * Check whether the given transaction reference is already used by any
     * Customer Payment, Vendor Transaction, or Business Expense.
     *
     * @return array{source: string, detail: string}|null
     */
    public static function findDuplicate(?string $reference, ?string $ignoreType = null, ?string $ignoreId = null): ?array
    {
        $normalized = trim((string) $reference);
        if ($normalized === '') {
            return null;
        }

        $ignoreId = $ignoreId !== null ? trim($ignoreId) : null;

        $needle = mb_strtolower($normalized);

        $paymentQuery = Payment::query()
            ->with('booking')
            ->whereNotNull('transaction_reference')
            ->whereRaw('LOWER(TRIM(transaction_reference)) = ?', [$needle]);

        if ($ignoreType === 'payment' && $ignoreId !== null && $ignoreId !== '') {
            $paymentQuery->where('id', '!=', $ignoreId);
        }

        if ($payment = $paymentQuery->first()) {
            $bookingRef = $payment->booking?->referenceLabel();

            return [
                'source' => 'Customer Payment',
                'detail' => $bookingRef
                    ? "Already recorded in Customer Payment ({$bookingRef})"
                    : "Already recorded in Customer Payment (#{$payment->id})",
            ];
        }

        $vendorTxQuery = VendorTransaction::query()
            ->with('vendor')
            ->whereNotNull('reference')
            ->whereRaw('LOWER(TRIM(reference)) = ?', [$needle]);

        if ($ignoreType === 'vendor_transaction' && $ignoreId !== null && $ignoreId !== '') {
            $vendorTxQuery->where('id', '!=', $ignoreId);
        }

        if ($vendorTx = $vendorTxQuery->first()) {
            $vendorName = $vendorTx->vendor?->vendor_name;

            return [
                'source' => 'Vendor Transaction',
                'detail' => $vendorName
                    ? "Already recorded in {$vendorTx->transaction_type} ({$vendorName})"
                    : "Already recorded in Vendor Transaction (#{$vendorTx->id})",
            ];
        }

        $expenseQuery = Expense::query()
            ->whereNotNull('reference')
            ->whereRaw('LOWER(TRIM(reference)) = ?', [$needle]);

        if ($ignoreType === 'expense' && $ignoreId !== null && $ignoreId !== '') {
            $expenseQuery->where('id', '!=', $ignoreId);
        }

        if ($expense = $expenseQuery->first()) {
            return [
                'source' => 'Business Expense',
                'detail' => $expense->category
                    ? "Already recorded in Business Expense ({$expense->category})"
                    : "Already recorded in Business Expense (#{$expense->id})",
            ];
        }

        return null;
    }

    /**
     * Validate uniqueness and throw a ValidationException if duplicate exists.
     */
    public static function assertUnique(?string $reference, string $field, ?string $ignoreType = null, ?string $ignoreId = null): void
    {
        $duplicate = self::findDuplicate($reference, $ignoreType, $ignoreId);
        if (! $duplicate) {
            return;
        }

        session()->flash('duplicate_ref_popup', [
            'message' => self::DUPLICATE_MESSAGE,
            'detail' => $duplicate['detail'],
        ]);

        throw ValidationException::withMessages([
            $field => self::DUPLICATE_MESSAGE,
        ]);
    }
}
