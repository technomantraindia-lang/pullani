<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use Illuminate\View\View;

class CustomerChecklistController extends Controller
{
    public function index(): View
    {
        $customers = Customer::orderBy('full_name')->get();
        $bookings = Booking::orderByDesc('created_at')->get();

        return view('checklist.index', compact('customers', 'bookings'));
    }
}
