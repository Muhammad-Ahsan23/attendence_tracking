<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficeSetting;
use Illuminate\Http\Request;

class OfficeSettingsController extends Controller
{
    public function index()
    {
        // keyBy collection — safe even if table is empty
        $settings = OfficeSetting::tableExists()
            ? OfficeSetting::all()->keyBy('key')
            : collect();

        $preview = [
            'office_start'   => OfficeSetting::get('office_start_time',          '17:00'),
            'late_threshold' => OfficeSetting::get('late_threshold_time',         '17:30'),
            'checkin_cutoff' => OfficeSetting::get('checkin_cutoff_time',         '18:00'),
            'next_day_end'   => OfficeSetting::get('next_day_window_end',         '02:00'),
            'feedback_req'   => OfficeSetting::get('checkout_feedback_required',  false),
        ];

        return view('admin.settings.index', compact('settings', 'preview'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'office_start_time'          => 'required|date_format:H:i',
            'late_threshold_time'        => 'required|date_format:H:i',
            'checkin_cutoff_time'        => 'required|date_format:H:i',
            'next_day_window_end'        => 'required|date_format:H:i',
            'checkout_feedback_required' => 'nullable|boolean',
        ]);

        $start  = strtotime($validated['office_start_time']);
        $late   = strtotime($validated['late_threshold_time']);
        $cutoff = strtotime($validated['checkin_cutoff_time']);

        if ($late < $start) {
            return back()->withErrors(['late_threshold_time' => 'Late threshold office start time se pehle nahi ho sakta.']);
        }
        if ($cutoff <= $late) {
            return back()->withErrors(['checkin_cutoff_time' => 'Cutoff time late threshold ke baad honi chahiye.']);
        }

        OfficeSetting::setMany([
            'office_start_time'          => $validated['office_start_time'],
            'late_threshold_time'        => $validated['late_threshold_time'],
            'checkin_cutoff_time'        => $validated['checkin_cutoff_time'],
            'next_day_window_end'        => $validated['next_day_window_end'],
            'checkout_feedback_required' => $request->boolean('checkout_feedback_required') ? '1' : '0',
        ]);

        return back()->with('success', 'Office settings save ho gayi! ✓');
    }
}
