<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => Setting::query()->first() ?? new Setting([
                'shop_name' => 'Plant POS Inventory System',
                'invoice_prefix' => 'INV',
                'product_code_prefix' => 'PRD',
                'tax_percentage' => 0,
                'receipt_footer_note' => 'Thank you for your purchase.',
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'shop_address' => ['nullable', 'string', 'max:1000'],
            'shop_phone' => ['nullable', 'string', 'max:50'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'product_code_prefix' => ['required', 'string', 'max:20'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'receipt_footer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $settings = Setting::query()->first();

        if ($settings) {
            $settings->update($data);
        } else {
            Setting::create($data);
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Settings updated successfully.');
    }
}
