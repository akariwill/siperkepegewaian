<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private AuditService $audit) {}
    public function index(): View { return view('settings.index', ['settings' => SystemSetting::query()->orderBy('group')->orderBy('label')->get()]); }
    public function update(Request $request): RedirectResponse
    {
        $allowed = SystemSetting::query()->pluck('key')->all(); $data = $request->validate(['settings' => ['required', 'array'], 'settings.*' => ['nullable', 'string', 'max:5000']]);
        foreach ($data['settings'] as $key => $value) if (in_array($key, $allowed, true)) { $setting = SystemSetting::query()->where('key', $key)->firstOrFail(); $old = $setting->value; $setting->update(['value' => $value]); $this->audit->record('setting.updated', $setting, ['value' => $old], ['value' => $value]); }
        return back()->with('status', 'Pengaturan sistem diperbarui.');
    }
}
