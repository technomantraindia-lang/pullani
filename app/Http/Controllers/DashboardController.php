<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CrmTaxSetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $isAdmin = (bool) ($request->user()?->isAdmin());
        $openLeads = Lead::whereNotIn('status', ['Converted', 'Lost'])->count();
        $dueLeadsCount = Lead::whereNotIn('status', ['Converted', 'Lost'])
            ->whereNotNull('next_follow_up')
            ->where('next_follow_up', '<=', now()->toDateString())
            ->count();
        $customersCount = Customer::count();
        $bookingsCount = Booking::count();
        $invoicesCount = Invoice::count();
        $packagesCount = Package::count();
        $tax = CrmTaxSetting::first();

        $recentBookings = Booking::with(['customer', 'package'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $allBookings = Booking::select('booking_date', 'created_at', 'booking_status', 'tour_type')->get();
        $statusCounts = [
            'Confirmed' => $allBookings->where('booking_status', 'Confirmed')->count(),
            'Enquiry' => $allBookings->where('booking_status', 'Enquiry')->count(),
            'On Tour' => $allBookings->where('booking_status', 'On Tour')->count(),
            'Completed' => $allBookings->where('booking_status', 'Completed')->count(),
            'Cancelled' => $allBookings->where('booking_status', 'Cancelled')->count(),
        ];

        // Last 6 months booking trend
        $trendLabels = [];
        $trendCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->startOfMonth()->subMonths($i);
            $ym = $month->format('Y-m');
            $trendLabels[] = $month->format('M');
            $trendCounts[] = $allBookings->filter(function ($b) use ($ym) {
                $dateStr = $b->booking_date ?: $b->created_at?->toDateString();

                return $dateStr && str_starts_with($dateStr, $ym);
            })->count();
        }

        $customers = Customer::orderBy('full_name')->get();
        $packages = Package::orderBy('package_name')->get();
        $bookings = Booking::with('customer')->orderByDesc('created_at')->get();

        if (! $isAdmin) {
            $domesticCount = $allBookings->filter(fn ($b) => ($b->tour_type ?: 'Domestic') === 'Domestic')->count();
            $internationalCount = $allBookings->filter(fn ($b) => $b->tour_type === 'International')->count();
            $followUpLeads = Lead::whereNotIn('status', ['Converted', 'Lost'])
                ->orderByRaw('CASE WHEN next_follow_up IS NULL THEN 1 ELSE 0 END, next_follow_up ASC')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();

            return view('employee-dashboard', compact(
                'openLeads',
                'dueLeadsCount',
                'customersCount',
                'bookingsCount',
                'invoicesCount',
                'packagesCount',
                'tax',
                'recentBookings',
                'statusCounts',
                'trendLabels',
                'trendCounts',
                'domesticCount',
                'internationalCount',
                'followUpLeads',
                'customers',
                'packages',
                'bookings',
            ));
        }

        $bookingValue = (float) Booking::sum('final_amount');
        $paymentsReceived = (float) Payment::sum('amount');
        $outstandingBalance = (float) Booking::sum('balance_amount');

        return view('dashboard', compact(
            'openLeads',
            'dueLeadsCount',
            'customersCount',
            'bookingsCount',
            'bookingValue',
            'paymentsReceived',
            'outstandingBalance',
            'invoicesCount',
            'packagesCount',
            'tax',
            'recentBookings',
            'trendLabels',
            'trendCounts',
            'statusCounts',
            'customers',
            'packages',
            'bookings',
        ));
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['items' => []]);
        }

        $items = [];

        Lead::where('customer_name', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")
            ->orWhere('destination', 'like', "%{$q}%")
            ->limit(4)
            ->get()
            ->each(function (Lead $l) use (&$items): void {
                $items[] = [
                    'type' => 'Lead',
                    'title' => $l->customer_name,
                    'sub' => $l->destination.($l->phone ? ' · '.$l->phone : ''),
                    'url' => route('leads.index'),
                ];
            });

        Customer::where('full_name', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")
            ->orWhere('city', 'like', "%{$q}%")
            ->limit(4)
            ->get()
            ->each(function (Customer $c) use (&$items): void {
                $items[] = [
                    'type' => 'Customer',
                    'title' => $c->full_name,
                    'sub' => ($c->phone ?: 'No phone').($c->city ? ' · '.$c->city : ''),
                    'url' => route('customer-ledger.index', ['customer' => $c->id]),
                ];
            });

        Booking::with('customer')
            ->where('booking_reference', 'like', "%{$q}%")
            ->orWhere('package_description', 'like', "%{$q}%")
            ->limit(4)
            ->get()
            ->each(function (Booking $b) use (&$items): void {
                $items[] = [
                    'type' => 'Booking',
                    'title' => $b->referenceLabel().' · '.($b->customer?->full_name ?? 'Customer'),
                    'sub' => $b->package_description ?: $b->booking_status,
                    'url' => route('bookings.index'),
                ];
            });

        return response()->json(['items' => array_slice($items, 0, 10)]);
    }
}
