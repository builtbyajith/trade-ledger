<?php

namespace App\Http\Controllers;

use App\Models\IndianState;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    public function edit()
    {
        Gate::authorize('manage-settings');

        $settings = ShopSetting::firstOrFail();
        $states = IndianState::orderBy('code')->get();

        return view('settings.edit', compact('settings', 'states'));
    }

    public function update(Request $request)
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'shop_name' => 'required|string|max:255',
            'gstin' => 'nullable|string|size:15',
            'state_code' => 'required|string|size:2',
            'address' => 'required|string',
            'phone' => 'required|string|max:20',
            'bank_name' => 'nullable|string|max:100',
            'account_no' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:20',
            'upi_id' => 'nullable|string|max:100',
            'eway_inter_state_limit' => 'required|numeric|min:0',
            'eway_intra_state_limit' => 'required|numeric|min:0',
            'eway_intra_use_50k' => 'sometimes|boolean',
            'default_retail_format' => 'required|in:thermal_80mm,thermal_58mm,a4,a5',
            'default_wholesale_format' => 'required|in:a4,a5,thermal_80mm',
            'label_format' => 'required|in:thermal_50x25,thermal_38x25_2up,a4_sticker_sheet',
            'auto_print_on_save' => 'sometimes|boolean',
            'allow_negative_stock' => 'nullable|boolean',
        ]);

        $settings = ShopSetting::firstOrFail();
        $stateName = IndianState::where('code', $validated['state_code'])->value('name') ?? 'Tamil Nadu';

        $settings->update(array_merge($validated, [
            'gstin' => ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null,
            'state_name' => $stateName,
            'eway_intra_use_50k' => $request->boolean('eway_intra_use_50k'),
            'auto_print_on_save' => $request->boolean('auto_print_on_save'),
            'allow_negative_stock' => $request->boolean('allow_negative_stock'),
        ]));

        return back()->with('success', 'Shop, E-Way Bill, and Printer settings saved.');
    }
}