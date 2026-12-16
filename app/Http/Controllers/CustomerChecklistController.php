<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\View\View;

class CustomerChecklistController extends Controller
{
    public function index(): View
    {
        $customers = Customer::orderBy('full_name')->get();
        $bookings = Booking::orderByDesc('created_at')->get();
        $payments = Payment::orderByDesc('payment_date')->get();
        $activeTab = 'checklist';

        return view('communications.index', compact('customers', 'bookings', 'payments', 'activeTab'));
    }
}
