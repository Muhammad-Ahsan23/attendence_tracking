<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfficeHoliday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HolidayController extends Controller
{
    public function index()
    {
        $holidays = OfficeHoliday::with('creator')
            ->orderBy('date', 'desc')
            ->paginate(20);

        return view('admin.holidays.index', compact('holidays'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'date'        => 'required|date|unique:office_holidays,date',
            'description' => 'nullable|string|max:255',
        ]);

        OfficeHoliday::create([
            ...$validated,
            'created_by' => Auth::id(),
            'is_active'  => true,
        ]);

        return back()->with('success', 'Holiday add kar diya gaya.');
    }

    public function update(Request $request, OfficeHoliday $holiday)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'date'        => 'required|date|unique:office_holidays,date,' . $holiday->id,
            'description' => 'nullable|string|max:255',
        ]);

        $holiday->update($validated);

        return back()->with('success', 'Holiday update ho gayi.');
    }

    public function destroy(OfficeHoliday $holiday)
    {
        $holiday->delete();
        return back()->with('success', 'Holiday delete ho gayi.');
    }

    /**
     * Toggle holiday on/off (admin can disable without deleting).
     */
    public function toggle(OfficeHoliday $holiday)
    {
        $holiday->update(['is_active' => !$holiday->is_active]);
        $status = $holiday->is_active ? 'enable' : 'disable';
        return back()->with('success', "Holiday {$status} ho gayi.");
    }
}
