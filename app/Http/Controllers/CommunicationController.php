<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::orderBy('full_name')->get();
        $bookings = Booking::with('package')->orderByDesc('created_at')->get();
        $payments = Payment::orderByDesc('payment_date')->get();
        $activeTab = $request->query('tab') === 'checklist' ? 'checklist' : 'messages';

        return view('communications.index', compact('customers', 'bookings', 'payments', 'activeTab'));
    }
}
