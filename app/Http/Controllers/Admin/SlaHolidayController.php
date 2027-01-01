<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SlaHoliday;
use App\Services\SlaClock;
use Illuminate\Http\Request;

class SlaHolidayController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'unique:sla_holidays,date'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        SlaHoliday::create($data);
        app(SlaClock::class)->flush();

        return redirect()->route('admin.sla.edit')->with('success', 'Holiday added.');
    }

    public function destroy(SlaHoliday $holiday)
    {
        $holiday->delete();
        app(SlaClock::class)->flush();

        return redirect()->route('admin.sla.edit')->with('success', 'Holiday removed.');
    }
}
