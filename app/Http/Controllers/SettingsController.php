<?php

namespace App\Http\Controllers;

use App\Models\CrmTaxSetting;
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

        return view('settings.index', compact('tax'));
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
}
