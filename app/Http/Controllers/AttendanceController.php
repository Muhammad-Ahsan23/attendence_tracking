<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\OfficeSetting;
use App\Models\OfficeHoliday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function dashboard()
    {
        $user       = Auth::user();
        $now        = now();
        $attendance = $user->todayAttendance();
        $isHoliday  = OfficeHoliday::isHoliday($now);

        // Pass dynamic settings to view (safe fallback if table missing)
        $settings = [
            'office_start'    => OfficeSetting::get('office_start_time',          '17:00'),
            'late_threshold'  => OfficeSetting::get('late_threshold_time',         '17:30'),
            'checkin_cutoff'  => OfficeSetting::get('checkin_cutoff_time',         '18:00'),
            'next_day_end'    => OfficeSetting::get('next_day_window_end',         '02:00'),
            'feedback_req'    => (bool) OfficeSetting::get('checkout_feedback_required', false),
        ];

        $monthlyStats      = $user->monthlyStats();
        $recentAttendances = $user->attendances()->orderBy('date','desc')->take(30)->get();
        $pendingReasons    = $user->attendances()->where('reason_status','pending')->count();

        // Determine current state for the UI
        $canCheck   = Attendance::canCheckIn($now);
        $isLateNow  = Attendance::isLate($now);
        $cutoffTime = Attendance::checkinCutoff();
        $lateTime   = Attendance::lateThreshold();

        return view('user.dashboard', compact(
            'user','now','attendance','isHoliday',
            'monthlyStats','recentAttendances','pendingReasons',
            'settings','canCheck','isLateNow','cutoffTime','lateTime'
        ));
    }

    public function checkIn(Request $request)
    {
        $user = Auth::user();
        $now  = now();

        if (OfficeHoliday::isHoliday($now)) {
            return back()->with('error', 'Aaj office holiday hai. Attendance nahi lag sakti.');
        }

        $canCheck = Attendance::canCheckIn($now);
        if (!$canCheck['allowed']) {
            return back()->with('error', $canCheck['message']);
        }

        $forDate  = $canCheck['next_day'] ? $now->copy()->subDay()->toDateString() : $now->toDateString();
        $existing = Attendance::where('user_id', $user->id)->where('date', $forDate)->first();

        if ($existing && $existing->check_in_time) {
            return back()->with('error', 'Aap already check-in kar chuke hain.');
        }

        // Reason required for late or next-day
        $isLate = Attendance::isLate($now);
        if ($isLate || $canCheck['next_day']) {
            $request->validate([
                'late_reason' => 'required|string|min:10|max:500',
            ], [
                'late_reason.required' => $canCheck['next_day']
                    ? 'Kal ki attendance ke liye valid reason dena zaroori hai.'
                    : 'Late check-in ke liye reason batana zaroori hai.',
                'late_reason.min' => 'Reason kam az kam 10 characters ka hona chahiye.',
            ]);
        }

        $data = [
            'user_id'          => $user->id,
            'date'             => $forDate,
            'check_in_time'    => $now,
            'status'           => $isLate ? 'late' : 'present',
            'is_late'          => $isLate,
            'is_next_day_mark' => $canCheck['next_day'],
            'check_in_ip'      => $request->ip(),
        ];

        if ($isLate || $canCheck['next_day']) {
            $data['late_reason']     = $request->input('late_reason');
            $data['reason_provided'] = true;
            $data['reason_status']   = 'pending';
        }

        $existing ? $existing->update($data) : Attendance::create($data);

        $lateStr = Attendance::lateThreshold()->format('h:i A');
        $msg = $isLate
            ? "Late check-in ({$lateStr} ke baad). Reason admin ko bhej diya gaya hai."
            : 'Check-in successful! Good evening 👋';

        if ($canCheck['next_day']) $msg = 'Kal ki attendance mark ho gayi. Admin review karega.';

        return back()->with('success', $msg);
    }

    public function checkOut(Request $request)
    {
        $user       = Auth::user();
        $now        = now();
        $attendance = $user->todayAttendance();

        if (!$attendance?->check_in_time) {
            return back()->with('error', 'Pehle check-in karein.');
        }
        if ($attendance->check_out_time) {
            return back()->with('error', 'Aap already check-out kar chuke hain.');
        }

        // Validate feedback if required
        $feedbackRequired = Attendance::checkoutFeedbackRequired();
        if ($feedbackRequired) {
            $request->validate([
                'checkout_note' => 'required|string|min:5|max:1000',
                'checkout_mood' => 'required|in:great,good,okay,tired,stressed',
            ], [
                'checkout_note.required' => 'Check-out ke waqt feedback dena zaroori hai.',
                'checkout_mood.required' => 'Apna mood select karein.',
            ]);
        } else {
            // Optional validation — accept if provided
            $request->validate([
                'checkout_note' => 'nullable|string|max:1000',
                'checkout_mood' => 'nullable|in:great,good,okay,tired,stressed',
            ]);
        }

        $attendance->update([
            'check_out_time' => $now,
            'check_out_ip'   => $request->ip(),
            'checkout_note'  => $request->input('checkout_note'),
            'checkout_mood'  => $request->input('checkout_mood'),
        ]);

        return back()->with('success', 'Check-out successful! See you tomorrow 👋');
    }

    public function history(Request $request)
    {
        $user  = Auth::user();
        $month = $request->get('month', now()->month);
        $year  = $request->get('year',  now()->year);

        $attendances = $user->attendances()
            ->forMonth($month, $year)
            ->orderBy('date', 'desc')
            ->paginate(31);

        $stats = $user->monthlyStats($month, $year);

        return view('user.attendance-history', compact('attendances','stats','month','year'));
    }
}
