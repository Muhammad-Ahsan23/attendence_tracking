@extends('layouts.app')
@section('title', 'Pending Reasons Review')
@section('page-title', 'Pending Reasons')

@section('content')
<div class="panel">
    <div class="panel-header">
        <div class="panel-title">Late / Next-Day Reasons — Pending Review</div>
        <span class="count-badge">{{ $pendingAttendances->total() }} pending</span>
    </div>

    @forelse($pendingAttendances as $att)
        <div class="reason-card {{ $att->is_next_day_mark ? 'reason-nextday' : 'reason-late' }}">
            <div class="reason-card-header">
                <div class="emp-info">
                    <div class="emp-avatar">{{ substr($att->user->name, 0, 1) }}</div>
                    <div>
                        <div class="emp-name">{{ $att->user->name }}</div>
                        <div class="emp-team">{{ $att->user->team?->name ?? 'No Team' }}</div>
                    </div>
                </div>
                <div class="reason-meta">
                    <span class="reason-date">{{ $att->date->format('D, d M Y') }}</span>
                    <span class="reason-type-badge {{ $att->is_next_day_mark ? 'badge-nextday' : 'badge-late' }}">
                        {{ $att->is_next_day_mark ? 'Next-Day Mark' : 'Late Check-in' }}
                    </span>
                    @if($att->check_in_time)
                        <span class="check-time">Checked in: {{ $att->check_in_time->format('h:i A') }}</span>
                    @endif
                </div>
            </div>

            <div class="reason-text">
                <i class="fas fa-quote-left"></i>
                {{ $att->late_reason }}
            </div>

            <form action="{{ route('admin.attendance.review', $att) }}" method="POST" class="review-form">
                @csrf
                <input type="text" name="admin_remark" placeholder="Admin remark (optional)..." maxlength="255">
                <div class="review-actions">
                    <button type="submit" name="action" value="approved" class="btn-approve">
                        <i class="fas fa-check"></i> Approve
                    </button>
                    <button type="submit" name="action" value="rejected" class="btn-reject">
                        <i class="fas fa-times"></i> Reject
                    </button>
                </div>
            </form>
        </div>
    @empty
        <div class="empty-state" style="padding:3rem;text-align:center">
            <i class="fas fa-check-circle fa-3x" style="color:#10b981;margin-bottom:1rem"></i>
            <p>Koi pending reason nahi hai. Sab clear hai! ✓</p>
        </div>
    @endforelse

    {{ $pendingAttendances->links() }}
</div>
@endsection
