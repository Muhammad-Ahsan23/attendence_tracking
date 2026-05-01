@extends('layouts.app')
@section('title', 'My Dashboard')
@section('page-title', 'My Attendance Dashboard')

@section('content')

{{-- ── Settings passed from controller (dynamic, from DB) ──────────────── --}}
@php
    $officeStart   = $settings['office_start'];
    $lateThreshold = $settings['late_threshold'];
    $checkinCutoff = $settings['checkin_cutoff'];
    $nextDayEnd    = $settings['next_day_end'];
    $feedbackReq   = $settings['feedback_req'];

    // Convert "HH:MM" → readable
    function toAmPm($t) {
        [$h,$m] = explode(':',$t);
        $h = (int)$h; $m = (int)$m;
        $ap = $h >= 12 ? 'PM' : 'AM';
        $h12 = $h % 12 ?: 12;
        return sprintf('%d:%02d %s', $h12, $m, $ap);
    }
@endphp

<div class="dashboard-grid">

    {{-- ── Check-in / Check-out Card ─────────────────────────────────────── --}}
    <div class="checkin-card {{ $attendance?->check_out_time ? 'checked-out' : ($attendance?->check_in_time ? 'checked-in' : '') }}">

        {{-- Header row --}}
        <div class="checkin-header">
            <div>
                <div class="checkin-date" id="liveDateLabel">{{ now()->format('l, d M Y') }}</div>
                <div class="checkin-subtitle" id="liveStatusLabel">
                    @if($isHoliday)
                        🏖️ Office Holiday — Enjoy your day!
                    @elseif($attendance?->check_out_time)
                        ✅ Checked out at {{ $attendance->check_out_time->format('h:i A') }}
                    @elseif($attendance?->check_in_time)
                        🟢 Checked in at {{ $attendance->check_in_time->format('h:i A') }}
                        @if($attendance->is_late)<span class="late-badge">LATE</span>@endif
                    @else
                        Office hours: {{ toAmPm($officeStart) }} → {{ toAmPm($checkinCutoff) }}
                    @endif
                </div>
            </div>
            <div class="status-ring {{ $attendance?->check_in_time ? 'active' : '' }}" id="statusRing">
                <i class="fas {{ $attendance?->check_out_time ? 'fa-moon' : ($attendance?->check_in_time ? 'fa-sun' : 'fa-fingerprint') }}"></i>
            </div>
        </div>

        {{-- Live clock (actual current time) --}}
        <div class="live-clock-display">
            <div class="lc-time" id="lcTime">--:--:--</div>
            <div class="lc-window" id="lcWindow">—</div>
        </div>

        @if(!$isHoliday)

            @if(!$attendance?->check_in_time)
            {{-- ── CHECK IN FORM ─────────────────────────────────────── --}}
            <form action="{{ route('attendance.checkin') }}" method="POST" id="checkInForm">
                @csrf

                {{-- Dynamic warning box (updated by JS) --}}
                <div id="dynamicWarning" class="time-warning" style="display:none"></div>

                {{-- Late reason box (shown by JS when needed) --}}
                <div id="reasonBox" class="reason-box" style="display:none">
                    <label>Wajah batayein <span class="required">*</span></label>
                    <textarea name="late_reason" id="lateReasonInput" rows="3"
                              placeholder="Valid reason likhein (minimum 10 characters)..."
                              minlength="10" maxlength="500"></textarea>
                </div>

                <button type="submit" class="btn-checkin" id="checkInBtn">
                    <i class="fas fa-fingerprint"></i>
                    Mark Attendance
                </button>
            </form>

            @elseif(!$attendance->check_out_time)
            {{-- ── CHECK OUT FORM ────────────────────────────────────── --}}
            <div class="working-since">
                Working since: <strong>{{ $attendance->check_in_time->format('h:i A') }}</strong>
                <span class="elapsed" id="elapsed"></span>
            </div>

            <form action="{{ route('attendance.checkout') }}" method="POST" id="checkOutForm">
                @csrf

                {{-- Mood selector --}}
                <div class="mood-section">
                    <div class="mood-label">Aaj kaisa laga? <span class="{{ $feedbackReq ? 'required' : 'optional-tag' }}">{{ $feedbackReq ? '*' : '(optional)' }}</span></div>
                    <div class="mood-row" id="moodRow">
                        @foreach(\App\Models\Attendance::MOODS as $key => $mood)
                            <label class="mood-btn">
                                <input type="radio" name="checkout_mood" value="{{ $key }}" {{ $feedbackReq ? 'required' : '' }}>
                                <span class="mood-emoji">{{ $mood['emoji'] }}</span>
                                <span class="mood-lbl">{{ $mood['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Note / feedback --}}
                <div class="reason-box" style="margin-top:.75rem">
                    <label>
                        Aaj kya kiya / koi feedback
                        <span class="{{ $feedbackReq ? 'required' : 'optional-tag' }}">{{ $feedbackReq ? '*' : '(optional)' }}</span>
                    </label>
                    <textarea name="checkout_note" rows="3"
                              placeholder="e.g. Aaj feature X complete kiya, meeting thi, etc."
                              {{ $feedbackReq ? 'required minlength=5' : '' }}
                              maxlength="1000"></textarea>
                </div>

                <button type="submit" class="btn-checkout">
                    <i class="fas fa-sign-out-alt"></i> Check Out
                </button>
            </form>

            @else
            {{-- ── ALREADY CHECKED OUT ──────────────────────────────── --}}
            <div class="worked-info">
                <span><i class="fas fa-clock"></i> Total: <strong>{{ $attendance->working_hours ?? 'N/A' }}</strong></span>
                <span><i class="fas fa-sign-in-alt"></i> In: {{ $attendance->check_in_time->format('h:i A') }}</span>
                <span><i class="fas fa-sign-out-alt"></i> Out: {{ $attendance->check_out_time->format('h:i A') }}</span>
            </div>

            @if($attendance->checkout_mood)
                @php $moodData = $attendance->mood_data; @endphp
                <div class="checkout-feedback-summary">
                    <span class="cf-mood">{{ $moodData['emoji'] }} {{ $moodData['label'] }}</span>
                    @if($attendance->checkout_note)
                        <div class="cf-note">"{{ $attendance->checkout_note }}"</div>
                    @endif
                </div>
            @endif
            @endif

        @endif

        {{-- Reason approval status --}}
        @if($attendance?->reason_provided)
            <div class="reason-status reason-{{ $attendance->reason_status }}">
                <i class="fas fa-{{ $attendance->reason_status === 'approved' ? 'check' : ($attendance->reason_status === 'rejected' ? 'times' : 'hourglass-half') }}"></i>
                Reason:
                @if($attendance->reason_status === 'pending') Admin review pending
                @elseif($attendance->reason_status === 'approved') Approved ✓
                @else Rejected — {{ $attendance->admin_remark }}
                @endif
            </div>
        @endif

    </div>

    {{-- ── Monthly Stats ─────────────────────────────────────────────────── --}}
    <div class="stats-panel">
        <div class="panel-title">{{ now()->format('F Y') }}</div>
        <div class="stats-grid">
            <div class="stat-box stat-present"><div class="stat-number">{{ $monthlyStats['present'] }}</div><div class="stat-label">Present</div></div>
            <div class="stat-box stat-late">   <div class="stat-number">{{ $monthlyStats['late'] }}</div>   <div class="stat-label">Late</div></div>
            <div class="stat-box stat-absent"> <div class="stat-number">{{ $monthlyStats['absent'] }}</div> <div class="stat-label">Absent</div></div>
            <div class="stat-box stat-holiday"><div class="stat-number">{{ $monthlyStats['holiday'] }}</div><div class="stat-label">Holidays</div></div>
        </div>
    </div>

    {{-- ── Recent Attendance ──────────────────────────────────────────────── --}}
    <div class="recent-panel">
        <div class="panel-title">Recent Attendance</div>
        <div class="attendance-list">
            @forelse($recentAttendances as $record)
                <div class="att-row">
                    <div class="att-date">
                        <span class="att-day">{{ $record->date->format('D') }}</span>
                        <span class="att-num">{{ $record->date->format('d') }}</span>
                    </div>
                    <div class="att-details">
                        <span class="att-in">
                            @if($record->check_in_time)<i class="fas fa-sign-in-alt"></i> {{ $record->check_in_time->format('h:i A') }}
                            @else <span class="text-muted">—</span>@endif
                        </span>
                        <span class="att-out">
                            @if($record->check_out_time)<i class="fas fa-sign-out-alt"></i> {{ $record->check_out_time->format('h:i A') }}
                            @elseif($record->check_in_time)<span class="text-muted">No checkout</span>
                            @else<span class="text-muted">—</span>@endif
                        </span>
                    </div>
                    @if($record->checkout_mood)
                        <span title="{{ \App\Models\Attendance::MOODS[$record->checkout_mood]['label'] ?? '' }}" style="font-size:16px">
                            {{ \App\Models\Attendance::MOODS[$record->checkout_mood]['emoji'] ?? '' }}
                        </span>
                    @endif
                    <span class="status-badge status-{{ $record->status_badge }}">
                        {{ ucfirst($record->status) }}@if($record->is_late)(Late)@endif
                    </span>
                </div>
            @empty
                <div class="empty-state">No attendance records yet.</div>
            @endforelse
        </div>
        <a href="{{ route('attendance.history') }}" class="view-all-link">View Full History →</a>
    </div>

</div>

@push('styles')
<style>
.live-clock-display {
    text-align:center;
    padding:1rem 0 1.25rem;
    border-bottom:1px solid var(--border);
    margin-bottom:1.25rem;
}
.lc-time {
    font-family:var(--mono);
    font-size:36px;
    font-weight:800;
    letter-spacing:.05em;
    color:var(--text);
    line-height:1;
}
.lc-window {
    margin-top:.4rem;
    font-size:13px;
    font-weight:600;
    display:inline-block;
    padding:.25rem .75rem;
    border-radius:20px;
}
.lc-window.on-time  { background:var(--green)20;  color:var(--green); }
.lc-window.late     { background:var(--yellow)20; color:var(--yellow); }
.lc-window.blocked  { background:var(--red)20;    color:var(--red); }
.lc-window.next-day { background:var(--accent)20; color:var(--accent); }

.optional-tag { color:var(--text-3); font-size:11px; font-weight:normal; }

/* Mood selector */
.mood-section { margin-bottom:.5rem; }
.mood-label   { font-size:12px; font-weight:600; color:var(--text-2); margin-bottom:.6rem; }
.mood-row     { display:flex; gap:.5rem; flex-wrap:wrap; }
.mood-btn     { cursor:pointer; }
.mood-btn input { display:none; }
.mood-btn span.mood-emoji {
    display:block;
    font-size:24px;
    text-align:center;
    padding:.4rem .5rem;
    border-radius:var(--radius-sm);
    border:2px solid transparent;
    background:var(--bg-3);
    transition:all .15s;
    line-height:1;
}
.mood-btn span.mood-lbl { display:block; text-align:center; font-size:10px; color:var(--text-3); margin-top:2px; }
.mood-btn:hover .mood-emoji { border-color:var(--border); transform:scale(1.1); }
.mood-btn input:checked ~ .mood-emoji { border-color:var(--accent); background:var(--accent)15; transform:scale(1.12); }

.checkout-feedback-summary {
    margin-top:.75rem;
    padding:.6rem .8rem;
    background:var(--bg-3);
    border-radius:var(--radius-sm);
    font-size:13px;
}
.cf-mood { font-weight:700; }
.cf-note { color:var(--text-2); font-style:italic; margin-top:.25rem; }
</style>
@endpush

@push('scripts')
<script>
// ── Settings from PHP ────────────────────────────────────────────────────────
const SETTINGS = {
    start:   '{{ $officeStart }}',
    late:    '{{ $lateThreshold }}',
    cutoff:  '{{ $checkinCutoff }}',
    nextDay: '{{ $nextDayEnd }}',
};

function timeToMin(t) {
    const [h, m] = t.split(':').map(Number);
    return h * 60 + m;
}
function toAmPmStr(t) {
    const [h, m] = t.split(':').map(Number);
    const ap = h >= 12 ? 'PM' : 'AM';
    return `${h%12||12}:${String(m).padStart(2,'0')} ${ap}`;
}

const lateMin   = timeToMin(SETTINGS.late);
const cutoffMin = timeToMin(SETTINGS.cutoff);
const ndEndMin  = timeToMin(SETTINGS.nextDay); // e.g. 2*60 = 120

// ── Live clock ────────────────────────────────────────────────────────────────
function updateDashClock() {
    const now  = new Date();
    const hh   = String(now.getHours()).padStart(2,'0');
    const mm   = String(now.getMinutes()).padStart(2,'0');
    const ss   = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('lcTime').textContent = `${hh}:${mm}:${ss}`;

    const nowMin = now.getHours() * 60 + now.getMinutes();
    const lcWin  = document.getElementById('lcWindow');
    const reasonBox  = document.getElementById('reasonBox');
    const dynWarn    = document.getElementById('dynamicWarning');
    const checkInBtn = document.getElementById('checkInBtn');
    const lateInput  = document.getElementById('lateReasonInput');

    if (!lcWin) return; // not on check-in state

    let windowClass, windowText;
    let showReason = false;
    let showWarning = false;
    let warningClass = '';
    let warningText = '';
    let btnDisabled = false;

    const isNextDayWindow = now.getHours() < parseInt(SETTINGS.nextDay.split(':')[0]);

    if (isNextDayWindow) {
        windowClass = 'next-day';
        windowText  = `🌙 Next-day mark window (until ${toAmPmStr(SETTINGS.nextDay)})`;
        showReason  = true;
        showWarning = true;
        warningClass = 'warning';
        warningText  = `Aap kal ki attendance laga rahe hain. Valid reason zaroori hai.`;
    } else if (nowMin >= cutoffMin) {
        windowClass = 'blocked';
        windowText  = `🚫 Check-in blocked (after ${toAmPmStr(SETTINGS.cutoff)})`;
        btnDisabled = true;
        showWarning = true;
        warningClass = '';
        warningText  = `${toAmPmStr(SETTINGS.cutoff)} ke baad attendance nahi lag sakti.`;
    } else if (nowMin >= lateMin) {
        windowClass = 'late';
        windowText  = `⚠️ Late zone (after ${toAmPmStr(SETTINGS.late)})`;
        showReason  = true;
        showWarning = true;
        warningClass = 'warning';
        warningText  = `${toAmPmStr(SETTINGS.late)} ke baad check-in ho raha hai — Late mark hoga. Reason batayein.`;
    } else {
        windowClass = 'on-time';
        windowText  = `✅ On-time (before ${toAmPmStr(SETTINGS.late)})`;
    }

    lcWin.className   = 'lc-window ' + windowClass;
    lcWin.textContent = windowText;

    if (dynWarn) {
        dynWarn.style.display = showWarning ? 'flex' : 'none';
        dynWarn.className = 'time-warning' + (warningClass ? ' ' + warningClass : '');
        dynWarn.textContent = warningText;
    }

    if (reasonBox) {
        reasonBox.style.display = showReason ? 'block' : 'none';
        if (lateInput) lateInput.required = showReason;
    }

    if (checkInBtn) checkInBtn.disabled = btnDisabled;
}

setInterval(updateDashClock, 1000);
updateDashClock();

// ── Elapsed working time ──────────────────────────────────────────────────────
@if($attendance?->check_in_time && !$attendance?->check_out_time)
const checkInTime = new Date('{{ $attendance->check_in_time->toIso8601String() }}');
function updateElapsed() {
    const diff = Math.floor((Date.now() - checkInTime) / 1000);
    const h = Math.floor(diff / 3600);
    const m = Math.floor((diff % 3600) / 60);
    const el = document.getElementById('elapsed');
    if (el) el.textContent = `(${h}h ${m}m working)`;
}
setInterval(updateElapsed, 30000);
updateElapsed();
@endif
</script>
@endpush

@endsection
