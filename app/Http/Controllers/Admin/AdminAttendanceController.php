<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Models\Team;
use App\Models\OfficeHoliday;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminAttendanceController extends Controller
{
    /**
     * Admin dashboard – company-wide stats.
     */
    public function dashboard()
    {
        $today = today();
        $now   = now();

        // Today's overview
        $totalEmployees   = User::where('role', 'employee')->where('is_active', true)->count();
        $presentToday     = Attendance::whereDate('date', $today)
            ->whereIn('status', ['present', 'late'])
            ->whereNotNull('check_in_time')
            ->count();
        $lateToday        = Attendance::whereDate('date', $today)->where('is_late', true)->count();
        $absentToday      = $totalEmployees - $presentToday;
        $checkedOutToday  = Attendance::whereDate('date', $today)->whereNotNull('check_out_time')->count();
        $pendingReasons   = Attendance::pending()->count();
        $isHoliday        = OfficeHoliday::isHoliday($now);

        // Monthly stats (current month)
        $month = now()->month;
        $year  = now()->year;
        $monthlyPresent = Attendance::whereMonth('date', $month)->whereYear('date', $year)
            ->where('status', 'present')->count();
        $monthlyLate    = Attendance::whereMonth('date', $month)->whereYear('date', $year)
            ->where('is_late', true)->count();
        $monthlyAbsent  = Attendance::whereMonth('date', $month)->whereYear('date', $year)
            ->where('status', 'absent')->count();

        // Team-wise today
        $teams = Team::withCount(['activeUsers as total',
        ])->with(['users' => function ($q) use ($today) {
            $q->with(['attendances' => function ($q2) use ($today) {
                $q2->whereDate('date', $today);
            }]);
        }])->active()->get();

        // Recent attendance records
        $recentAttendances = Attendance::with('user.team')
            ->whereDate('date', $today)
            ->orderBy('check_in_time', 'desc')
            ->take(20)
            ->get();

        $upcomingHolidays = OfficeHoliday::upcoming()->active()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalEmployees', 'presentToday', 'lateToday', 'absentToday',
            'checkedOutToday', 'pendingReasons', 'isHoliday',
            'monthlyPresent', 'monthlyLate', 'monthlyAbsent',
            'teams', 'recentAttendances', 'upcomingHolidays',
            'month', 'year'
        ));
    }

    /**
     * Full attendance list with filters.
     */
    public function index(Request $request)
    {
        $query = Attendance::with('user.team')->orderBy('date', 'desc')->orderBy('check_in_time', 'desc');

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('team_id')) {
            $query->whereHas('user', fn($q) => $q->where('team_id', $request->team_id));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('month')) {
            $query->whereMonth('date', $request->month)->whereYear('date', $request->year ?? now()->year);
        }

        $attendances = $query->paginate(30)->withQueryString();
        $teams       = Team::active()->pluck('name', 'id');
        $employees   = User::where('role', 'employee')->orderBy('name')->pluck('name', 'id');

        return view('admin.attendance.index', compact('attendances', 'teams', 'employees'));
    }

    /**
     * Approve or reject a late/next-day reason.
     */
    public function reviewReason(Request $request, Attendance $attendance)
    {
        $request->validate([
            'action'       => 'required|in:approved,rejected',
            'admin_remark' => 'nullable|string|max:255',
        ]);

        $attendance->update([
            'reason_status' => $request->action,
            'admin_remark'  => $request->admin_remark,
        ]);

        $label = $request->action === 'approved' ? 'approve' : 'reject';

        return back()->with('success', "Reason {$label} kar diya gaya.");
    }

    /**
     * Manually mark attendance for an employee (admin override).
     */
    public function manualMark(Request $request)
    {
        $request->validate([
            'user_id'       => 'required|exists:users,id',
            'date'          => 'required|date',
            'check_in_time' => 'required|date_format:H:i',
            'check_out_time'=> 'nullable|date_format:H:i',
            'status'        => 'required|in:present,late,absent,holiday,half_day',
            'admin_remark'  => 'nullable|string|max:255',
        ]);

        $date       = Carbon::parse($request->date);
        $checkIn    = Carbon::parse($request->date . ' ' . $request->check_in_time);
        $checkOut   = $request->check_out_time
            ? Carbon::parse($request->date . ' ' . $request->check_out_time)
            : null;

        Attendance::updateOrCreate(
            ['user_id' => $request->user_id, 'date' => $date->toDateString()],
            [
                'check_in_time'  => $checkIn,
                'check_out_time' => $checkOut,
                'status'         => $request->status,
                'is_late'        => $request->status === 'late',
                'admin_remark'   => $request->admin_remark,
                'reason_status'  => 'approved',
            ]
        );

        return back()->with('success', 'Attendance manually marked.');
    }

    /**
     * Pending reasons list for admin review.
     */
    public function pendingReasons()
    {
        $pendingAttendances = Attendance::with('user.team')
            ->pending()
            ->orderBy('date', 'desc')
            ->paginate(20);

        return view('admin.attendance.pending-reasons', compact('pendingAttendances'));
    }
}
