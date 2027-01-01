<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketPriority;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SlaHoliday;
use App\Models\SlaPolicy;
use App\Services\SlaClock;
use Illuminate\Http\Request;

class SlaPolicyController extends Controller
{
    public function edit()
    {
        return view('admin.sla.edit', [
            'policies' => SlaPolicy::all()->keyBy('priority'),
            'schedule' => app(SlaClock::class)->schedule(),
            'holidays' => SlaHoliday::orderBy('date')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $rules = [];

        foreach (TicketPriority::cases() as $p) {
            $rules["response.{$p->value}"] = ['required', 'integer', 'min:1', 'max:10080'];
            $rules["resolution.{$p->value}"] = ['required', 'integer', 'min:1', 'max:43200', "gte:response.{$p->value}"];
        }

        $data = $request->validate($rules, [
            'gte' => 'The resolution time must be at least as long as the response time.',
        ]);

        // The working week is saved only when the form sends it. Everything is checked before anything is saved.
        $schedule = null;

        if ($request->boolean('schedule')) {
            $schedule = $request->validate([
                'work_days' => ['required', 'array', 'min:1'],
                'work_days.*' => ['integer', 'between:0,6'],
                'work_start' => ['required', 'date_format:H:i'],
                'work_end' => ['required', 'date_format:H:i', 'after:work_start'],
            ], [
                'work_days.required' => 'Choose at least one working day.',
                'work_end.after' => 'The closing time must be after the opening time.',
            ]);
        }

        foreach (TicketPriority::cases() as $p) {
            SlaPolicy::updateOrCreate(
                ['priority' => $p->value],
                [
                    'response_minutes' => (int) $data['response'][$p->value],
                    'resolution_minutes' => (int) $data['resolution'][$p->value],
                    // An unticked checkbox sends nothing, so it means "24/7".
                    'business_hours_only' => $request->boolean("business.{$p->value}"),
                ]
            );
        }

        if ($schedule) {
            $days = collect($schedule['work_days'])->map(fn ($d) => (int) $d)->unique()->sort()->values()->all();

            Setting::put('sla_work_days', implode(',', $days));
            Setting::put('sla_work_start', $schedule['work_start']);
            Setting::put('sla_work_end', $schedule['work_end']);
        }

        app(SlaClock::class)->flush();

        return redirect()->route('admin.sla.edit')
            ->with('success', 'SLA settings saved. They apply to new tickets and to tickets whose priority is changed.');
    }
}
