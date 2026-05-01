@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
<div class="admin-dashboard">

    {{-- ── Today's KPI Strip ────────────────────────────────────────────── --}}
    <div class="kpi-strip">
        <div class="kpi-card kpi-total">
            <i class="fas fa-users kpi-icon"></i>
            <div class="kpi-data">
                <div class="kpi-num">{{ $totalEmployees }}</div>
                <div class="kpi-label">Total Employees</div>
            </div>
        </div>
        <div class="kpi-card kpi-present">
            <i class="fas fa-user-check kpi-icon"></i>
            <div class="kpi-data">
                <div class="kpi-num">{{ $presentToday }}</div>
                <div class="kpi-label">Present Today</div>
            </div>
        </div>
        <div class="kpi-card kpi-late">
            <i class="fas fa-user-clock kpi-icon"></i>
            <div class="kpi-data">
                <div class="kpi-num">{{ $lateToday }}</div>
                <div class="kpi-label">Late Today</div>
            </div>
        </div>
        <div class="kpi-card kpi-absent">
            <i class="fas fa-user-times kpi-icon"></i>
            <div class="kpi-data">
                <div class="kpi-num">{{ $absentToday }}</div>
                <div class="kpi-label">Absent Today</div>
            </div>
        </div>
        <div class="kpi-card kpi-checkout">
            <i class="fas fa-door-open kpi-icon"></i>
            <div class="kpi-data">
                <div class="kpi-num">{{ $checkedOutToday }}</div>
                <div class="kpi-label">Checked Out</div>
            </div>
        </div>
        @if($pendingReasons > 0)
        <div class="kpi-card kpi-pending">
            <i class="fas fa-hourglass-half kpi-icon"></i>
            <div class="kpi-data">
                <div class="kpi-num">{{ $pendingReasons }}</div>
                <div class="kpi-label">
                    <a href="{{ route('admin.attendance.pending') }}">Pending Reasons</a>
                </div>
            </div>
        </div>
        @endif
    </div>

    @if($isHoliday)
        <div class="alert alert-info holiday-banner">
            <i class="fas fa-umbrella-beach fa-lg"></i>
            <strong>Aaj Office Holiday hai!</strong> Employees ko attendance ki zaroorat nahi.
        </div>
    @endif

    <div class="admin-grid">

        {{-- ── Monthly Overview ─────────────────────────────────────────── --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">{{ now()->format('F Y') }} — Monthly Overview</div>
            </div>
            <div class="monthly-bars">
                @php
                    $monthTotal = $monthlyPresent + $monthlyLate + $monthlyAbsent;
                    $pPct = $monthTotal > 0 ? round($monthlyPresent / $monthTotal * 100) : 0;
                    $lPct = $monthTotal > 0 ? round($monthlyLate    / $monthTotal * 100) : 0;
                    $aPct = $monthTotal > 0 ? round($monthlyAbsent  / $monthTotal * 100) : 0;
                @endphp
                <div class="bar-row">
                    <span class="bar-label">Present</span>
                    <div class="bar-track"><div class="bar-fill bar-green" style="width:{{ $pPct }}%"></div></div>
                    <span class="bar-val">{{ $monthlyPresent }}</span>
                </div>
                <div class="bar-row">
                    <span class="bar-label">Late</span>
                    <div class="bar-track"><div class="bar-fill bar-yellow" style="width:{{ $lPct }}%"></div></div>
                    <span class="bar-val">{{ $monthlyLate }}</span>
                </div>
                <div class="bar-row">
                    <span class="bar-label">Absent</span>
                    <div class="bar-track"><div class="bar-fill bar-red" style="width:{{ $aPct }}%"></div></div>
                    <span class="bar-val">{{ $monthlyAbsent }}</span>
                </div>
            </div>
        </div>

        {{-- ── Teams Status ──────────────────────────────────────────────── --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">Teams Today</div>
                <a href="{{ route('admin.teams.index') }}" class="panel-link">Manage →</a>
            </div>
            <div class="teams-list">
                @foreach($teams as $team)
                    @php
                        $teamPresent = $team->users->filter(fn($u) =>
                            $u->attendances->isNotEmpty() && $u->attendances->first()->check_in_time
                        )->count();
                        $teamTotal = $team->users->count();
                    @endphp
                    <div class="team-row">
                        <div class="team-dot" style="background:{{ $team->color }}"></div>
                        <div class="team-name">{{ $team->name }}</div>
                        <div class="team-progress">
                            <div class="mini-bar">
                                <div class="mini-fill" style="width:{{ $teamTotal > 0 ? round($teamPresent/$teamTotal*100) : 0 }}%; background:{{ $team->color }}"></div>
                            </div>
                        </div>
                        <div class="team-count">{{ $teamPresent }}/{{ $teamTotal }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ── Live Attendance Feed ─────────────────────────────────────── --}}
        <div class="panel panel-wide">
            <div class="panel-header">
                <div class="panel-title">Today's Attendance Feed</div>
                <a href="{{ route('admin.attendance.index') }}" class="panel-link">View All →</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Team</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAttendances as $att)
                            <tr>
                                <td>
                                    <div class="emp-cell">
                                        <div class="emp-avatar">{{ substr($att->user->name, 0, 1) }}</div>
                                        {{ $att->user->name }}
                                    </div>
                                </td>
                                <td>
                                    @if($att->user->team)
                                        <span class="team-tag" style="background:{{ $att->user->team->color }}20;color:{{ $att->user->team->color }}">
                                            {{ $att->user->team->name }}
                                        </span>
                                    @else —
                                    @endif
                                </td>
                                <td>{{ $att->check_in_time?->format('h:i A') ?? '—' }}</td>
                                <td>{{ $att->check_out_time?->format('h:i A') ?? '—' }}</td>
                                <td>{{ $att->working_hours ?? '—' }}</td>
                                <td>
                                    <span class="status-badge status-{{ $att->status_badge }}">
                                        {{ ucfirst($att->status) }}
                                        @if($att->is_late)(Late)@endif
                                        @if($att->is_next_day_mark)(Next Day)@endif
                                    </span>
                                    @if($att->reason_status === 'pending')
                                        <span class="status-badge status-warning">Reason Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Koi attendance record nahi mila aaj.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Upcoming Holidays ─────────────────────────────────────────── --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">Upcoming Holidays</div>
                <a href="{{ route('admin.holidays.index') }}" class="panel-link">Manage →</a>
            </div>
            @forelse($upcomingHolidays as $holiday)
                <div class="holiday-row">
                    <div class="holiday-date">{{ $holiday->date->format('d M') }}</div>
                    <div class="holiday-info">
                        <div class="holiday-name">{{ $holiday->name }}</div>
                        <div class="holiday-desc">{{ $holiday->description }}</div>
                    </div>
                    <span class="toggle-badge {{ $holiday->is_active ? 'active' : 'inactive' }}">
                        {{ $holiday->is_active ? 'Active' : 'Off' }}
                    </span>
                </div>
            @empty
                <div class="empty-state">No upcoming holidays.</div>
            @endforelse
        </div>

        {{-- ── Manual Mark Form ─────────────────────────────────────────── --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">Manual Attendance Mark</div>
            </div>
            <form action="{{ route('admin.attendance.manual') }}" method="POST" class="compact-form">
                @csrf
                <div class="form-row">
                    <label>Employee</label>
                    <select name="user_id" required>
                        <option value="">Select...</option>
                        @foreach(\App\Models\User::where('role','employee')->where('is_active',true)->orderBy('name')->get() as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->team?->name ?? 'No Team' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <label>Date</label>
                    <input type="date" name="date" value="{{ today()->toDateString() }}" required>
                </div>
                <div class="form-row-2">
                    <div>
                        <label>Check In</label>
                        <input type="time" name="check_in_time" required>
                    </div>
                    <div>
                        <label>Check Out</label>
                        <input type="time" name="check_out_time">
                    </div>
                </div>
                <div class="form-row">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="present">Present</option>
                        <option value="late">Late</option>
                        <option value="absent">Absent</option>
                        <option value="half_day">Half Day</option>
                        <option value="holiday">Holiday</option>
                    </select>
                </div>
                <div class="form-row">
                    <label>Admin Remark</label>
                    <input type="text" name="admin_remark" placeholder="Optional note...">
                </div>
                <button type="submit" class="btn-primary">Mark Attendance</button>
            </form>
        </div>

    </div>
</div>
@endsection
