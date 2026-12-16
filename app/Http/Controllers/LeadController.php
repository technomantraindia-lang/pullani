<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $allLeads = Lead::orderByDesc('created_at')->get();
        $today = now()->toDateString();

        $totalLeads = $allLeads->count();
        $openLeads = $allLeads->filter(fn (Lead $l) => ! in_array($l->status, ['Converted', 'Lost'], true))->count();
        $dueLeads = $allLeads->filter(fn (Lead $l) => $l->next_follow_up && $l->next_follow_up <= $today && ! in_array($l->status, ['Converted', 'Lost'], true))->count();
        $hotLeads = $allLeads->filter(fn (Lead $l) => $l->priority === 'Hot' && ! in_array($l->status, ['Converted', 'Lost'], true))->count();

        $leads = $allLeads;

        return view('leads.index', compact(
            'leads',
            'totalLeads',
            'openLeads',
            'dueLeads',
            'hotLeads',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?: 'New';
        $data['priority'] = $data['priority'] ?: 'Warm';
        $data['follow_up_history'] = $data['follow_up_history'] ?? '';

        Lead::create($data);

        return redirect()->route('leads.index')->with('success', 'Lead saved successfully.');
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $data = $this->validated($request);
        $lead->update($data);

        return redirect()->route('leads.index')->with('success', 'Lead updated successfully.');
    }

    public function updateStatus(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:New,Contacted,Interested,Quotation Sent,Follow-up,Converted,Lost'],
        ]);

        $lead->update(['status' => $validated['status']]);

        return redirect()->route('leads.index')->with('success', "Lead status updated to {$validated['status']}.");
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $lead->delete();

        return redirect()->route('leads.index')->with('success', 'Lead deleted.');
    }

    public function convert(Request $request, Lead $lead): RedirectResponse
    {
        if ($lead->status === 'Converted') {
            return redirect()->route('leads.index')->with('error', 'This lead is already converted.');
        }

        DB::transaction(function () use ($request, $lead): void {
            $customer = Customer::create([
                'full_name' => $lead->customer_name,
                'phone' => $lead->phone ?: null,
                'email' => $lead->email ?: null,
                'city' => $lead->city ?: null,
                'notes' => 'Converted from Lead Management. '.($lead->remarks ?: ''),
                'created_by' => $request->user()->id,
            ]);

            $booking = Booking::create([
                'customer_id' => $customer->id,
                'booking_date' => now()->toDateString(),
                'travel_start_date' => $lead->travel_date ?: null,
                'passenger_count' => (int) ($lead->passenger_count ?: 1),
                'package_description' => $lead->destination ?: 'Travel enquiry',
                'total_amount' => (float) ($lead->estimated_value ?: 0),
                'discount' => 0,
                'amount_received' => 0,
                'booking_status' => 'Enquiry',
                'notes' => 'Created by converting CRM lead. Lead ID: '.$lead->id,
                'created_by' => $request->user()->id,
            ]);

            $lead->update([
                'status' => 'Converted',
                'converted_customer_id' => $customer->id,
                'converted_booking_id' => $booking->id,
                'converted_at' => now(),
            ]);
        });

        return redirect()->route('leads.index')->with('success', 'Lead converted successfully. Customer and booking have been created.');
    }

    public function export(): StreamedResponse
    {
        $cols = [
            'customer_name', 'phone', 'email', 'city', 'destination',
            'travel_date', 'passenger_count', 'trip_type', 'lead_source',
            'estimated_value', 'status', 'priority', 'next_follow_up',
            'remarks', 'follow_up_history',
        ];

        $leads = Lead::orderByDesc('created_at')->get();

        return response()->streamDownload(function () use ($cols, $leads): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $cols);
            foreach ($leads as $lead) {
                $row = [];
                foreach ($cols as $col) {
                    $row[] = $lead->{$col};
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'Pullani_Holidays_Leads.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    public function print(): View
    {
        $leads = Lead::orderByDesc('created_at')->get();
        $title = 'Lead Management';
        $cols = [
            ['customer_name', 'Customer'],
            ['phone', 'Mobile'],
            ['destination', 'Destination'],
            ['travel_date', 'Travel date'],
            ['lead_source', 'Source'],
            ['status', 'Status'],
            ['priority', 'Priority'],
            ['next_follow_up', 'Next follow-up'],
            ['estimated_value', 'Estimated value'],
            ['remarks', 'Remarks'],
        ];
        $rows = $leads->map(fn (Lead $l) => $l->toArray())->all();

        return view('print.table', compact('title', 'cols', 'rows'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'travel_date' => ['nullable', 'date'],
            'passenger_count' => ['nullable', 'integer', 'min:1'],
            'trip_type' => ['nullable', 'string', 'max:50'],
            'lead_source' => ['nullable', 'string', 'max:50'],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'max:50'],
            'priority' => ['required', 'string', 'max:50'],
            'next_follow_up' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'follow_up_history' => ['nullable', 'string'],
        ]);
    }
}
