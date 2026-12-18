<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Expense;
use App\Support\TransactionReferenceChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        $expenses = Expense::with('booking.customer')->orderByDesc('created_at')->get();
        $bookings = Booking::with('customer')->orderByDesc('created_at')->get();

        return view('expenses.index', compact('expenses', 'bookings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        Expense::create($data);

        return redirect()->route('expenses.index')->with('success', 'Expense saved.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $expense->update($this->validated($request, $expense));

        return redirect()->route('expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }

    private function validated(Request $request, ?Expense $ignoreExpense = null): array
    {
        $data = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['booking_id'] = ($data['booking_id'] ?? null) ?: null;
        $data['reference'] = trim((string) ($data['reference'] ?? '')) ?: null;
        TransactionReferenceChecker::assertUnique(
            $data['reference'],
            'reference',
            'expense',
            $ignoreExpense?->id ? (string) $ignoreExpense->id : null,
        );

        return $data;
    }
}
