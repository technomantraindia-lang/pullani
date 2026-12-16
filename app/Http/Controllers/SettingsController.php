<?php

namespace App\Http\Controllers;

use App\Models\CrmTaxSetting;
use App\Models\GstRule;
use App\Models\Invoice;
use App\Support\CrmFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $tax = CrmTaxSetting::first() ?? new CrmTaxSetting([
            'gst_enabled' => false,
            'seller_gstin' => '',
            'seller_state' => 'Maharashtra',
            'seller_state_code' => '27',
        ]);

        $gstRules = GstRule::orderByDesc('is_default')->orderBy('rate')->orderBy('name')->get();

        return view('settings.index', compact('tax', 'gstRules'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seller_gstin' => ['nullable', 'string', 'max:50'],
            'seller_state' => ['nullable', 'string', 'max:100'],
            'seller_state_code' => ['nullable', 'string', 'max:10'],
        ]);

        $payload = [
            'gst_enabled' => $request->boolean('gst_enabled'),
            'seller_gstin' => $validated['seller_gstin'] ?: null,
            'seller_state' => $validated['seller_state'] ?: null,
            'seller_state_code' => $validated['seller_state_code'] ?: null,
        ];

        $existing = CrmTaxSetting::first();
        if ($existing) {
            $existing->update($payload);
        } else {
            CrmTaxSetting::create($payload);
        }

        return redirect()->route('settings.index')->with('success', 'Settings saved');
    }

    public function storeGstRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'hsn_sac' => ['nullable', 'string', 'max:30'],
        ]);

        $makeDefault = $request->boolean('is_default') || GstRule::count() === 0;
        if ($makeDefault) {
            GstRule::query()->update(['is_default' => false]);
        }

        GstRule::create([
            'name' => trim($validated['name']),
            'rate' => round((float) $validated['rate'], 2),
            'hsn_sac' => ! empty($validated['hsn_sac']) ? trim($validated['hsn_sac']) : null,
            'is_default' => $makeDefault,
            'is_active' => true,
        ]);

        if ($makeDefault) {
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
        }

        return redirect()->route('settings.index')->with('success', 'GST rule created and ready for invoices.');
    }

    public function setDefaultGstRule(GstRule $rule): RedirectResponse
    {
        GstRule::query()->update(['is_default' => false]);
        $rule->update(['is_default' => true, 'is_active' => true]);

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

        return redirect()->route('settings.index')->with('success', "{$rule->name} ({$rule->rate}%) set as default GST rule.");
    }

    public function destroyGstRule(GstRule $rule): RedirectResponse
    {
        $wasDefault = $rule->is_default;
        $rule->delete();

        if ($wasDefault) {
            $next = GstRule::where('is_active', true)->orderBy('rate')->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return redirect()->route('settings.index')->with('success', 'GST rule deleted.');
    }

    public function applyDefaultToExistingInvoices(): RedirectResponse
    {
        $defaultRule = GstRule::where('is_active', true)->where('is_default', true)->first()
            ?? GstRule::where('is_active', true)->orderBy('rate')->first();

        if (! $defaultRule) {
            return redirect()->route('settings.index')->with('error', 'Please create a GST rule first.');
        }

        $updated = 0;
        foreach (Invoice::all() as $invoice) {
            $breakdown = CrmFormat::invoiceTaxBreakdown($invoice);
            if ($breakdown['gst_rate'] <= 0) {
                $invoice->applyGstRule($defaultRule);
                $updated++;
            }
        }

        return redirect()->route('settings.index')
            ->with('success', "Applied {$defaultRule->name} ({$defaultRule->rate}%) to {$updated} non-GST ".($updated === 1 ? 'invoice' : 'invoices').'.');
    }
}
