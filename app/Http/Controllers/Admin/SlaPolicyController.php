<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketPriority;
use App\Http\Controllers\Controller;
use App\Models\SlaPolicy;
use Illuminate\Http\Request;

class SlaPolicyController extends Controller
{
    public function edit()
    {
        return view('admin.sla.edit', [
            'policies' => SlaPolicy::all()->keyBy('priority'),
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

        foreach (TicketPriority::cases() as $p) {
            SlaPolicy::updateOrCreate(
                ['priority' => $p->value],
                [
                    'response_minutes' => (int) $data['response'][$p->value],
                    'resolution_minutes' => (int) $data['resolution'][$p->value],
                ]
            );
        }

        return redirect()->route('admin.sla.edit')
            ->with('success', 'SLA targets saved. They apply to new tickets and to tickets whose priority is changed.');
    }
}
