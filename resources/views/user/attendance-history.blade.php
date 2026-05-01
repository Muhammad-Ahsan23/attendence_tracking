@extends('layouts.app')
@section('title', 'Attendance History')
@section('page-title', 'My Attendance History')

@section('content')

{{-- Filters --}}
<div class="panel" style="padding:.75rem 1.25rem">
    <form method="GET" action="{{ route('attendance.history') }}" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap">
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">MONTH</label>
            <select name="month">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">YEAR</label>
            <select name="year">
                @for($y = date('Y'); $y >= date('Y') - 2; $y--)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <button type="submit" class="btn-primary">Filter</button>
    </form>
</div>

{{-- Stats row --}}
<div class="kpi-strip" style="grid-template-columns:repeat(4,1fr)">
    <div class="kpi-card kpi-present"><i class="fas fa-check-circle kpi-icon"></i><div class="kpi-data"><div class="kpi-num">{{ $stats['present'] }}</div><div class="kpi-label">Present</div></div></div>
    <div class="kpi-card kpi-late">   <i class="fas fa-clock kpi-icon"></i>        <div class="kpi-data"><div class="kpi-num">{{ $stats['late'] }}</div>   <div class="kpi-label">Late</div></div></div>
    <div class="kpi-card kpi-absent"> <i class="fas fa-times-circle kpi-icon"></i> <div class="kpi-data"><div class="kpi-num">{{ $stats['absent'] }}</div> <div class="kpi-label">Absent</div></div></div>
    <div class="kpi-card" style="--icon-c:var(--cyan)"><i class="fas fa-umbrella-beach kpi-icon" style="color:var(--cyan)"></i><div class="kpi-data"><div class="kpi-num">{{ $stats['holiday'] }}</div><div class="kpi-label">Holidays</div></div></div>
</div>

<div class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Hours</th>
                    <th>Status</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td><span style="font-family:var(--mono);font-size:13px">{{ $att->date->format('d M Y') }}</span></td>
                        <td>{{ $att->date->format('l') }}</td>
                        <td>{{ $att->check_in_time?->format('h:i A') ?? '—' }}</td>
                        <td>{{ $att->check_out_time?->format('h:i A') ?? '—' }}</td>
                        <td>{{ $att->working_hours ?? '—' }}</td>
                        <td>
                            <span class="status-badge status-{{ $att->status_badge }}">
                                {{ ucfirst($att->status) }}
                                @if($att->is_late) (Late) @endif
                            </span>
                        </td>
                        <td>
                            @if($att->reason_provided)
                                <span class="status-badge reason-{{ $att->reason_status }}">
                                    {{ ucfirst($att->reason_status) }}
                                </span>
                                @if($att->admin_remark)
                                    <div style="font-size:11px;color:var(--text-3);margin-top:2px">{{ $att->admin_remark }}</div>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Is mahine koi attendance record nahi mila.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $attendances->links() }}
</div>
@endsection
