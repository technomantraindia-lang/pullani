<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\CrmTaxSetting;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\GstRule;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorTransaction;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Customer::exists() || Booking::exists() || Lead::exists()) {
            return;
        }

        $admin = User::where('email', 'admin@pullaniholidays.com')->first() ?? User::first();
        $adminId = $admin?->id;

        // 1. Travel Packages
        $packages = collect([
            [
                'package_name' => 'Dubai 5N/6D Family Tour',
                'destination' => 'Dubai, UAE',
                'duration' => '5 Nights / 6 Days',
                'selling_price' => 78000,
                'active' => true,
                'description' => 'Return flights, 4-star hotel, Desert Safari, Burj Khalifa & Marina Dhow Cruise.',
            ],
            [
                'package_name' => 'Bali Honeymoon Special',
                'destination' => 'Bali, Indonesia',
                'duration' => '6 Nights / 7 Days',
                'selling_price' => 64500,
                'active' => true,
                'description' => 'Private pool villa in Ubud & Kuta, Nusa Penida day trip & candlelight dinner.',
            ],
            [
                'package_name' => 'Kerala Backwaters 5N/6D',
                'destination' => 'Kochi, Munnar & Alleppey',
                'duration' => '5 Nights / 6 Days',
                'selling_price' => 38000,
                'active' => true,
                'description' => 'Tea gardens in Munnar, Thekkady wildlife & private Alleppey houseboat stay.',
            ],
            [
                'package_name' => 'Thailand Bangkok & Pattaya',
                'destination' => 'Bangkok & Pattaya',
                'duration' => '4 Nights / 5 Days',
                'selling_price' => 42000,
                'active' => true,
                'description' => 'Coral Island speed boat tour, Alcazar show & Bangkok city temple tour.',
            ],
            [
                'package_name' => 'Kashmir Paradise Tour',
                'destination' => 'Srinagar, Gulmarg & Pahalgam',
                'duration' => '5 Nights / 6 Days',
                'selling_price' => 34500,
                'active' => true,
                'description' => 'Dal Lake Shikara ride, Gondola phase 1 & Betaab Valley excursion.',
            ],
        ])->map(fn (array $p) => Package::create($p));

        // 2. Customers
        $customers = collect([
            ['full_name' => 'Rajesh Sharma', 'phone' => '9823011223', 'email' => 'rajesh.sharma@example.com', 'city' => 'Nashik', 'address' => '14 College Road, Nashik'],
            ['full_name' => 'Priya Mehta', 'phone' => '9890144556', 'email' => 'priya.mehta@example.com', 'city' => 'Pune', 'address' => '402 Kothrud Heights, Pune'],
            ['full_name' => 'Arvind Rao', 'phone' => '9820377889', 'email' => 'arvind.rao@example.com', 'city' => 'Mumbai', 'address' => 'B-12 Powai Lakeview, Mumbai'],
            ['full_name' => 'Sneha Kulkarni', 'phone' => '9765422110', 'email' => 'sneha.kulkarni@example.com', 'city' => 'Nashik', 'address' => '22 Gangapur Road, Nashik'],
            ['full_name' => 'Vikram Joshi', 'phone' => '9819255667', 'email' => 'vikram.joshi@example.com', 'city' => 'Thane', 'address' => 'Hiranandani Estate, Thane'],
            ['full_name' => 'Ananya Deshmukh', 'phone' => '9922388990', 'email' => 'ananya.d@example.com', 'city' => 'Nagpur', 'address' => 'Dharampeth Ext, Nagpur'],
        ])->map(fn (array $c) => Customer::create($c + ['created_by' => $adminId]));

        $today = Carbon::now()->toDateString();
        $m = fn (int $monthsAgo, int $day) => Carbon::now()->startOfMonth()->subMonths($monthsAgo)->addDays($day - 1)->toDateString();

        // 3. Bookings (14 across last 6 months for realistic trend curve + status donut)
        $bookingSpecs = [
            // 5 months ago (1)
            ['ref' => 'PH-1044', 'cust' => 0, 'pkg' => 2, 'date' => $m(5, 10), 'start' => $m(4, 15), 'end' => $m(4, 20), 'pax' => 4, 'total' => 152000, 'disc' => 4000, 'status' => 'Completed', 'paid' => 148000],
            // 4 months ago (2)
            ['ref' => 'PH-1045', 'cust' => 1, 'pkg' => 4, 'date' => $m(4, 6), 'start' => $m(3, 12), 'end' => $m(3, 17), 'pax' => 2, 'total' => 69000, 'disc' => 2000, 'status' => 'Completed', 'paid' => 67000],
            ['ref' => 'PH-1046', 'cust' => 2, 'pkg' => 3, 'date' => $m(4, 19), 'start' => $m(3, 25), 'end' => $m(3, 30), 'pax' => 3, 'total' => 126000, 'disc' => 6000, 'status' => 'Cancelled', 'paid' => 0],
            // 3 months ago (2)
            ['ref' => 'PH-1047', 'cust' => 3, 'pkg' => 0, 'date' => $m(3, 8), 'start' => $m(2, 10), 'end' => $m(2, 15), 'pax' => 2, 'total' => 156000, 'disc' => 6000, 'status' => 'Completed', 'paid' => 150000],
            ['ref' => 'PH-1048', 'cust' => 4, 'pkg' => 1, 'date' => $m(3, 21), 'start' => $m(2, 22), 'end' => $m(2, 28), 'pax' => 2, 'total' => 129000, 'disc' => 4000, 'status' => 'Completed', 'paid' => 125000],
            // 2 months ago (3)
            ['ref' => 'PH-1049', 'cust' => 5, 'pkg' => 2, 'date' => $m(2, 5), 'start' => $m(1, 8), 'end' => $m(1, 13), 'pax' => 5, 'total' => 190000, 'disc' => 5000, 'status' => 'Completed', 'paid' => 185000],
            ['ref' => 'PH-1050', 'cust' => 0, 'pkg' => 3, 'date' => $m(2, 14), 'start' => $m(1, 18), 'end' => $m(1, 22), 'pax' => 2, 'total' => 84000, 'disc' => 2000, 'status' => 'Confirmed', 'paid' => 50000],
            ['ref' => 'PH-1051', 'cust' => 1, 'pkg' => 0, 'date' => $m(2, 24), 'start' => $m(0, 2), 'end' => $m(0, 7), 'pax' => 2, 'total' => 156000, 'disc' => 6000, 'status' => 'On Tour', 'paid' => 120000],
            // 1 month ago (2)
            ['ref' => 'PH-1052', 'cust' => 2, 'pkg' => 4, 'date' => $m(1, 9), 'start' => $m(0, 14), 'end' => $m(0, 19), 'pax' => 4, 'total' => 138000, 'disc' => 3000, 'status' => 'On Tour', 'paid' => 100000],
            ['ref' => 'PH-1053', 'cust' => 3, 'pkg' => 1, 'date' => $m(1, 20), 'start' => Carbon::now()->addDays(12)->toDateString(), 'end' => Carbon::now()->addDays(18)->toDateString(), 'pax' => 2, 'total' => 129000, 'disc' => 4000, 'status' => 'Confirmed', 'paid' => 75000],
            // Current month (4)
            ['ref' => 'PH-1054', 'cust' => 4, 'pkg' => 2, 'date' => Carbon::now()->subDays(9)->toDateString(), 'start' => Carbon::now()->addDays(20)->toDateString(), 'end' => Carbon::now()->addDays(25)->toDateString(), 'pax' => 3, 'total' => 114000, 'disc' => 4000, 'status' => 'Enquiry', 'paid' => 0],
            ['ref' => 'PH-1055', 'cust' => 2, 'pkg' => 3, 'date' => Carbon::now()->subDays(5)->toDateString(), 'start' => Carbon::now()->addDays(25)->toDateString(), 'end' => Carbon::now()->addDays(29)->toDateString(), 'pax' => 2, 'total' => 80000, 'disc' => 4000, 'status' => 'Confirmed', 'paid' => 40000],
            ['ref' => 'PH-1056', 'cust' => 1, 'pkg' => 1, 'date' => Carbon::now()->subDays(3)->toDateString(), 'start' => Carbon::now()->addDays(32)->toDateString(), 'end' => Carbon::now()->addDays(38)->toDateString(), 'pax' => 2, 'total' => 102000, 'disc' => 4000, 'status' => 'Enquiry', 'paid' => 20000],
            ['ref' => 'PH-1057', 'cust' => 0, 'pkg' => 0, 'date' => $today, 'start' => Carbon::now()->addDays(40)->toDateString(), 'end' => Carbon::now()->addDays(45)->toDateString(), 'pax' => 2, 'total' => 130000, 'disc' => 5000, 'status' => 'Confirmed', 'paid' => 65000],
        ];

        $bookings = collect();
        foreach ($bookingSpecs as $idx => $spec) {
            $cust = $customers[$spec['cust']];
            $pkg = $packages[$spec['pkg']];
            $booking = Booking::create([
                'customer_id' => $cust->id,
                'package_id' => $pkg->id,
                'booking_reference' => $spec['ref'],
                'booking_date' => $spec['date'],
                'travel_start_date' => $spec['start'],
                'travel_end_date' => $spec['end'],
                'passenger_count' => $spec['pax'],
                'package_description' => $pkg->package_name,
                'total_amount' => $spec['total'],
                'discount' => $spec['disc'],
                'amount_received' => 0,
                'booking_status' => $spec['status'],
                'notes' => 'Demo booking for '.$cust->full_name,
                'created_by' => $adminId,
            ]);
            $bookings->push($booking);

            if ($spec['paid'] > 0) {
                $methods = ['UPI', 'Bank Transfer', 'Card', 'Cash'];
                Payment::create([
                    'booking_id' => $booking->id,
                    'customer_id' => $cust->id,
                    'payment_date' => $spec['date'],
                    'amount' => $spec['paid'],
                    'payment_method' => $methods[$idx % count($methods)],
                    'transaction_reference' => 'UTR'.(780100 + $idx),
                    'notes' => 'Booking payment received',
                    'received_by' => $adminId,
                ]);
            }
        }

        // 4. Leads
        $leadRows = [
            ['customer_name' => 'Amit Verma', 'phone' => '9822112233', 'email' => 'amit.v@example.com', 'city' => 'Nashik', 'destination' => 'Europe 9N/10D', 'travel_date' => Carbon::now()->addDays(60)->toDateString(), 'passenger_count' => 4, 'trip_type' => 'Family', 'lead_source' => 'Website', 'estimated_value' => 480000, 'status' => 'New', 'priority' => 'Hot', 'next_follow_up' => $today, 'remarks' => 'Looking for Schengen group tour in summer.'],
            ['customer_name' => 'Neha Patil', 'phone' => '9766114422', 'email' => 'neha.p@example.com', 'city' => 'Pune', 'destination' => 'Maldives Water Villa', 'travel_date' => Carbon::now()->addDays(45)->toDateString(), 'passenger_count' => 2, 'trip_type' => 'Couple', 'lead_source' => 'Instagram', 'estimated_value' => 195000, 'status' => 'Quotation Sent', 'priority' => 'Hot', 'next_follow_up' => $today, 'remarks' => 'Shared 3 resort options.'],
            ['customer_name' => 'Rohan Deshpande', 'phone' => '9890556677', 'email' => 'rohan.d@example.com', 'city' => 'Mumbai', 'destination' => 'Singapore & Cruise', 'travel_date' => Carbon::now()->addDays(50)->toDateString(), 'passenger_count' => 3, 'trip_type' => 'Family', 'lead_source' => 'WhatsApp', 'estimated_value' => 210000, 'status' => 'Interested', 'priority' => 'Warm', 'next_follow_up' => Carbon::now()->addDays(2)->toDateString(), 'remarks' => 'Requested Genting Dream Cruise details.'],
            ['customer_name' => 'Kiran Shinde', 'phone' => '9823445566', 'email' => null, 'city' => 'Nashik', 'destination' => 'Goa Weekend Group', 'travel_date' => Carbon::now()->addDays(25)->toDateString(), 'passenger_count' => 8, 'trip_type' => 'Group', 'lead_source' => 'Reference', 'estimated_value' => 96000, 'status' => 'Follow-up', 'priority' => 'Warm', 'next_follow_up' => Carbon::now()->addDays(1)->toDateString(), 'remarks' => 'Comparing North vs South Goa resorts.'],
            ['customer_name' => 'Meera Nair', 'phone' => '9811998877', 'email' => 'meera.n@example.com', 'city' => 'Thane', 'destination' => 'Andaman 5N/6D', 'travel_date' => Carbon::now()->addDays(35)->toDateString(), 'passenger_count' => 2, 'trip_type' => 'Couple', 'lead_source' => 'Google', 'estimated_value' => 76000, 'status' => 'Contacted', 'priority' => 'Cold', 'next_follow_up' => Carbon::now()->addDays(5)->toDateString(), 'remarks' => 'Checking leave approval.'],
            ['customer_name' => 'Rajesh Sharma', 'phone' => '9823011223', 'email' => 'rajesh.sharma@example.com', 'city' => 'Nashik', 'destination' => 'Dubai 5N/6D Family Tour', 'travel_date' => Carbon::now()->addDays(40)->toDateString(), 'passenger_count' => 2, 'trip_type' => 'Family', 'lead_source' => 'Reference', 'estimated_value' => 125000, 'status' => 'Converted', 'priority' => 'Hot', 'next_follow_up' => null, 'converted_customer_id' => $customers[0]->id, 'converted_booking_id' => $bookings->last()->id, 'converted_at' => now(), 'remarks' => 'Converted to PH-1057'],
        ];
        foreach ($leadRows as $lr) {
            Lead::create($lr + ['created_by' => $adminId, 'follow_up_history' => 'Initial enquiry logged.']);
        }

        // 5. GST Rules & Invoices (for recent bookings)
        if (! GstRule::exists()) {
            GstRule::create(['name' => 'Tour Package GST', 'rate' => 5, 'hsn_sac' => '998552', 'is_default' => true, 'is_active' => true]);
            GstRule::create(['name' => 'Hotel Accommodation GST', 'rate' => 12, 'hsn_sac' => '996311', 'is_default' => false, 'is_active' => true]);
            GstRule::create(['name' => 'Service & Air Ticketing GST', 'rate' => 18, 'hsn_sac' => '998551', 'is_default' => false, 'is_active' => true]);
        }

        $tax = CrmTaxSetting::first();
        if ($tax) {
            $tax->update(['gst_enabled' => true]);
        } else {
            CrmTaxSetting::create([
                'gst_enabled' => true,
                'seller_state' => 'Maharashtra',
                'seller_state_code' => '27',
            ]);
        }

        $defaultGstRule = GstRule::where('is_active', true)->where('is_default', true)->first();

        $invoiceTargetBookings = [$bookings[13], $bookings[11], $bookings[9], $bookings[7]];
        foreach ($invoiceTargetBookings as $i => $bk) {
            $items = [
                ['description' => $bk->package_description, 'qty' => $bk->passenger_count, 'rate' => round($bk->total_amount / max(1, $bk->passenger_count), 2), 'remarks' => 'All-inclusive holiday package', 'amount' => $bk->total_amount],
            ];
            $invoice = Invoice::create([
                'invoice_number' => 'INV-2026-00'.($i + 1),
                'booking_id' => $bk->id,
                'customer_id' => $bk->customer_id,
                'invoice_date' => $bk->booking_date,
                'due_date' => Carbon::parse($bk->booking_date)->addDays(10)->toDateString(),
                'description' => 'PHINV1:'.json_encode(['items' => $items, 'subtotal' => $bk->total_amount, 'discount' => $bk->discount]),
                'notes' => 'PHMETA1:'.json_encode(['discount' => $bk->discount, 'payment_mode' => 'RTGS / NEFT / UPI', 'transaction_reference' => 'UTR78010'.$i, 'additional_notes' => 'Confirmed itinerary invoice']),
                'invoice_amount' => $bk->final_amount,
                'created_by' => $adminId,
            ]);
            if ($defaultGstRule) {
                $invoice->applyGstRule($defaultGstRule);
            }
        }

        // 6. Vendors & Vendor Transactions
        $vendors = collect([
            ['vendor_name' => 'Al Naboodah Dubai DMC', 'contact_person' => 'Tariq Mansoor', 'phone' => '971501234567', 'email' => 'ops@dubaidmc.example.com', 'city' => 'Dubai'],
            ['vendor_name' => 'Bali Bliss Holidays DMC', 'contact_person' => 'Wayan Putra', 'phone' => '9822099881', 'email' => 'bookings@balibliss.example.com', 'city' => 'Denpasar'],
            ['vendor_name' => 'Malabar Houseboats & Tours', 'contact_person' => 'Suresh Menon', 'phone' => '9447112233', 'email' => 'suresh@malabartours.example.com', 'city' => 'Kochi'],
            ['vendor_name' => 'Air India / IndiGo Group Desk', 'contact_person' => 'Ritu Kapoor', 'phone' => '9811022334', 'email' => 'airdesk@example.com', 'city' => 'Mumbai'],
        ])->map(fn (array $v) => Vendor::create($v + ['created_by' => $adminId]));

        $vendorTx = [
            ['vendor_id' => $vendors[0]->id, 'booking_id' => $bookings[13]->id, 'transaction_type' => 'Purchase / Package Cost', 'transaction_date' => Carbon::now()->subDays(2)->toDateString(), 'amount' => 92000, 'payment_method' => null, 'reference' => 'DMC-DXB-901', 'description' => 'Dubai hotel, transfers & sightseeing land package'],
            ['vendor_id' => $vendors[0]->id, 'booking_id' => $bookings[13]->id, 'transaction_type' => 'Payment to Vendor', 'transaction_date' => $today, 'amount' => 45000, 'payment_method' => 'Bank Transfer', 'reference' => 'NEFT-88412', 'description' => '50% advance to Dubai DMC'],
            ['vendor_id' => $vendors[1]->id, 'booking_id' => $bookings[9]->id, 'transaction_type' => 'Purchase / Package Cost', 'transaction_date' => Carbon::now()->subDays(18)->toDateString(), 'amount' => 88000, 'payment_method' => null, 'reference' => 'BLI-442', 'description' => 'Bali villa & Nusa Penida ground package'],
            ['vendor_id' => $vendors[1]->id, 'booking_id' => $bookings[9]->id, 'transaction_type' => 'Payment to Vendor', 'transaction_date' => Carbon::now()->subDays(10)->toDateString(), 'amount' => 50000, 'payment_method' => 'Bank Transfer', 'reference' => 'SWIFT-3190', 'description' => 'Advance remittance to Bali DMC'],
            ['vendor_id' => $vendors[2]->id, 'booking_id' => $bookings[5]->id, 'transaction_type' => 'Purchase / Package Cost', 'transaction_date' => $m(2, 6), 'amount' => 132000, 'payment_method' => null, 'reference' => 'KER-210', 'description' => 'Kerala resorts & houseboat booking'],
            ['vendor_id' => $vendors[2]->id, 'booking_id' => $bookings[5]->id, 'transaction_type' => 'Payment to Vendor', 'transaction_date' => $m(1, 5), 'amount' => 132000, 'payment_method' => 'UPI', 'reference' => 'UPI-66120', 'description' => 'Full settlement to Malabar Tours'],
            ['vendor_id' => $vendors[3]->id, 'booking_id' => $bookings[11]->id, 'transaction_type' => 'Purchase / Package Cost', 'transaction_date' => Carbon::now()->subDays(4)->toDateString(), 'amount' => 48000, 'payment_method' => null, 'reference' => 'PNR-8821K', 'description' => 'Return air tickets Bangkok'],
        ];
        foreach ($vendorTx as $vt) {
            VendorTransaction::create($vt + ['created_by' => $adminId]);
        }

        // 7. Business Expenses
        $expenseRows = [
            ['expense_date' => Carbon::now()->subDays(14)->toDateString(), 'category' => 'Office Rent', 'description' => 'Viraj Trade Centre Office Rent', 'amount' => 28000, 'payment_method' => 'Bank Transfer', 'reference' => 'RENT-DEC'],
            ['expense_date' => Carbon::now()->subDays(10)->toDateString(), 'category' => 'Digital Marketing', 'description' => 'Instagram & Google Holiday Ads', 'amount' => 14500, 'payment_method' => 'Card', 'reference' => 'META-9921'],
            ['expense_date' => Carbon::now()->subDays(7)->toDateString(), 'category' => 'Staff Salary', 'description' => 'Travel Coordinator Monthly Payroll', 'amount' => 42000, 'payment_method' => 'Bank Transfer', 'reference' => 'SAL-DEC'],
            ['expense_date' => Carbon::now()->subDays(3)->toDateString(), 'category' => 'Internet & Utilities', 'description' => 'Fiber Broadband & Electricity', 'amount' => 3800, 'payment_method' => 'UPI', 'reference' => 'UTIL-401'],
        ];
        foreach ($expenseRows as $exp) {
            Expense::create($exp + ['created_by' => $adminId]);
        }
    }
}
