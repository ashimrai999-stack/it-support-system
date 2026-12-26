<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class HelpSettingController extends Controller
{
    public function edit()
    {
        return view('admin.help.settings', ['helpDesk' => Setting::helpDesk()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'help_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s,\/()]{5,40}$/'],
            'help_email' => ['nullable', 'email', 'max:100'],
            'help_hours' => ['nullable', 'string', 'max:100'],
            'help_location' => ['nullable', 'string', 'max:150'],
            'help_announcement' => ['nullable', 'string', 'max:300'],
        ], [
            'help_phone.regex' => 'Use digits, spaces, + - ( ) and commas only.',
        ]);

        foreach (array_keys(Setting::DEFAULTS) as $name) {
            Setting::put($name, $data[$name] ?? null);
        }

        return redirect()->route('admin.help-settings.edit')->with('success', 'Help desk details saved.');
    }
}
