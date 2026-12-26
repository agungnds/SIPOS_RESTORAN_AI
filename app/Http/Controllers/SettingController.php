<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $setting = Setting::current();

        return view('settings.index', compact('setting'));
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $setting = Setting::current();
        $setting->update($request->validated());

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan restoran dan struk berhasil disimpan.');
    }
}
