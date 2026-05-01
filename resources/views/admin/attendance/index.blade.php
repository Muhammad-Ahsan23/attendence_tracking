@extends('layouts.app')
@section('title', 'Attendance Records')
@section('page-title', 'All Attendance Records')

@section('content')
<div class="panel" style="padding:.75rem 1.25rem;margin-bottom:1rem">
    <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end">
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">DATE</label>
            <input type="date" name="date" value="{{ request('date') }}">
        </div>
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">TEAM</label>
            <select name="team_id">
                <option value="">All Teams</option>
                @foreach($teams as $id => $name)
                    <option value="{{ $id }}" {{ request('team_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">EMPLOYEE</label>
            <select name="user_id">
                <option value="">All Employees</option>
                @foreach($employees as $id => $name)
                    <option value="{{ $id }}" {{ request('user_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">STATUS</label>
            <select name="status">
                <option value="">All</option>
                @foreach(['present','late','absent','holiday','half_day'] as $s)
                    <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-primary">Filter</button>
        <a href="{{ route('admin.attendance.index') }}" class="btn-secondary">Reset</a>
    </form>
</div>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">Records ({{ $attendances->total() }})</div>
        <a href="{{ route('admin.attendance.pending') }}" class="btn-secondary" style="font-size:12px">
            <i class="fas fa-clock"></i> Pending Reasons
        </a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Team</th>
                    <th>Date</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Hours</th>
                    <th>Status</th>
                    <th>Reason</th>
                            <th>Feedback</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td>
                            <div class="emp-cell">
                                <div class="emp-avatar">{{ substr($att->user->name, 0, 1) }}</div>
                                <div>
                                    <div style="font-weight:600">{{ $att->user->name }}</div>
                                    <div style="font-size:11px;color:var(--text-3)">{{ $att->user->employee_id }}</div>
                                </div>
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
                        <td style="font-family:var(--mono);font-size:12px">{{ $att->date->format('d M Y') }}</td>
                        <td>{{ $att->check_in_time?->format('h:i A') ?? '—' }}</td>
                        <td>{{ $att->check_out_time?->format('h:i A') ?? '—' }}</td>
                        <td>{{ $att->working_hours ?? '—' }}</td>
                        <td>
                            <span class="status-badge status-{{ $att->status_badge }}">
                                {{ ucfirst($att->status) }}
                                @if($att->is_late)(Late)@endif
                                @if($att->is_next_day_mark)(Next Day)@endif
                            </span>
                        </td>
                        <td>
                            @if($att->reason_provided)
                                <span class="status-badge" style="background:var(--{{ $att->reason_status === 'approved' ? 'green' : ($att->reason_status === 'rejected' ? 'red' : 'yellow') }})20;color:var(--{{ $att->reason_status === 'approved' ? 'green' : ($att->reason_status === 'rejected' ? 'red' : 'yellow') }})">
                                    {{ ucfirst($att->reason_status) }}
                                </span>
                            @else —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">Is filter ke liye koi record nahi mila.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $attendances->links() }}
</div>
@endsection
