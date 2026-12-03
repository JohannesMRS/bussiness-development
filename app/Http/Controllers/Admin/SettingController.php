<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', ['commissionPercent' => Setting::commissionBp() / 100]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:50', 'decimal:0,2'],
        ]);

        Setting::put(Setting::COMMISSION_BP, (string) (int) round((float) $validated['commission_percent'] * 100));

        return redirect()->route('admin.settings.edit')->with('status', 'Komisi diperbarui. Berlaku untuk pesanan baru; pesanan lama tetap memakai komisi saat dibuat.');
    }
}
