@extends('layouts.app')
@section('title', 'Office Settings')
@section('page-title', 'Office Time Settings')

@section('content')

<div class="settings-layout">

    {{-- ── Left: Form ────────────────────────────────────────────────────── --}}
    <div class="panel settings-form-panel">
        <div class="panel-header">
            <div class="panel-title"><i class="fas fa-sliders-h" style="color:var(--accent);margin-right:.5rem"></i>Configure Office Hours</div>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST" id="settingsForm">
            @csrf
            @method('PUT')

            {{-- Office Start Time --}}
            <div class="setting-group">
                <div class="setting-label-row">
                    <div>
                        <div class="setting-label">Office Start Time</div>
                        <div class="setting-desc">Employees can check in starting from this time</div>
                    </div>
                    <span class="setting-current">{{ $preview['office_start'] }}</span>
                </div>
                <div class="time-input-wrap">
                    <i class="fas fa-play-circle time-icon" style="color:var(--green)"></i>
                    <input type="time" name="office_start_time"
                           value="{{ old('office_start_time', $settings->get('office_start_time')?->value ?? '17:00') }}"
                           class="time-input" required>
                    <span class="time-preview" id="preview_start"></span>
                </div>
                @error('office_start_time')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            {{-- Late Threshold --}}
            <div class="setting-group">
                <div class="setting-label-row">
                    <div>
                        <div class="setting-label">Late Threshold Time</div>
                        <div class="setting-desc">Check-ins <strong>after</strong> this time are auto-marked <span class="badge-late">LATE</span></div>
                    </div>
                    <span class="setting-current">{{ $preview['late_threshold'] }}</span>
                </div>
                <div class="time-input-wrap">
                    <i class="fas fa-exclamation-circle time-icon" style="color:var(--yellow)"></i>
                    <input type="time" name="late_threshold_time"
                           value="{{ old('late_threshold_time', $settings->get('late_threshold_time')?->value ?? '17:30') }}"
                           class="time-input" required>
                    <span class="time-preview" id="preview_late"></span>
                </div>
                @error('late_threshold_time')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            {{-- Cutoff Time --}}
            <div class="setting-group">
                <div class="setting-label-row">
                    <div>
                        <div class="setting-label">Check-in Cutoff Time</div>
                        <div class="setting-desc">No attendance allowed <strong>after</strong> this time on the same day</div>
                    </div>
                    <span class="setting-current">{{ $preview['checkin_cutoff'] }}</span>
                </div>
                <div class="time-input-wrap">
                    <i class="fas fa-ban time-icon" style="color:var(--red)"></i>
                    <input type="time" name="checkin_cutoff_time"
                           value="{{ old('checkin_cutoff_time', $settings->get('checkin_cutoff_time')?->value ?? '18:00') }}"
                           class="time-input" required>
                    <span class="time-preview" id="preview_cutoff"></span>
                </div>
                @error('checkin_cutoff_time')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            {{-- Next-day window --}}
            <div class="setting-group">
                <div class="setting-label-row">
                    <div>
                        <div class="setting-label">Next-Day Mark Window (End)</div>
                        <div class="setting-desc">After midnight, employees can mark previous day's attendance until this time</div>
                    </div>
                    <span class="setting-current">{{ $preview['next_day_end'] }}</span>
                </div>
                <div class="time-input-wrap">
                    <i class="fas fa-moon time-icon" style="color:var(--accent)"></i>
                    <input type="time" name="next_day_window_end"
                           value="{{ old('next_day_window_end', $settings->get('next_day_window_end')?->value ?? '02:00') }}"
                           class="time-input" required>
                    <span class="time-preview" id="preview_nextday"></span>
                </div>
                @error('next_day_window_end')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            {{-- Checkout Feedback Toggle --}}
            <div class="setting-group setting-group-toggle">
                <div class="toggle-setting-row">
                    <div>
                        <div class="setting-label">Require Checkout Feedback</div>
                        <div class="setting-desc">
                            If enabled, employees <strong>must</strong> leave a note + mood when checking out.
                            If disabled, feedback is optional but still shown.
                        </div>
                    </div>
                    <label class="big-toggle">
                        <input type="checkbox" name="checkout_feedback_required" value="1"
                               id="feedbackToggle"
                               {{ old('checkout_feedback_required', $settings->get('checkout_feedback_required')?->value) ? 'checked' : '' }}>
                        <span class="big-toggle-track">
                            <span class="big-toggle-thumb"></span>
                        </span>
                        <span class="big-toggle-label" id="feedbackLabel">
                            {{ old('checkout_feedback_required', $settings->get('checkout_feedback_required')?->value) ? 'Required' : 'Optional' }}
                        </span>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn-save">
                <i class="fas fa-save"></i> Save Settings
            </button>
        </form>
    </div>

    {{-- ── Right: Live Preview + Timeline ───────────────────────────────── --}}
    <div>

        {{-- Live Clock --}}
        <div class="panel clock-panel">
            <div class="panel-title" style="margin-bottom:.75rem">Current Server Time</div>
            <div class="big-clock" id="bigClock">--:--:--</div>
            <div class="clock-date" id="clockDate"></div>
            <div class="clock-status" id="clockStatus">—</div>
        </div>

        {{-- Timeline visual --}}
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">Daily Timeline</div>
            </div>
            <div class="timeline-wrap" id="timelineWrap">
                {{-- Rendered by JS --}}
            </div>
            <div class="timeline-legend">
                <span><span class="dot dot-green"></span> Office Open</span>
                <span><span class="dot dot-yellow"></span> Late Zone</span>
                <span><span class="dot dot-red"></span> Blocked</span>
                <span><span class="dot dot-purple"></span> Next-Day Window</span>
            </div>
        </div>

        {{-- Rule summary --}}
        <div class="panel rules-panel">
            <div class="panel-title" style="margin-bottom:.75rem">Current Rules Summary</div>
            <div class="rule-item">
                <i class="fas fa-check-circle" style="color:var(--green)"></i>
                <span>On-time: Before <strong id="sumLate">{{ $preview['late_threshold'] }}</strong></span>
            </div>
            <div class="rule-item">
                <i class="fas fa-clock" style="color:var(--yellow)"></i>
                <span>Late zone: <strong id="sumLateFrom">{{ $preview['late_threshold'] }}</strong> – <strong id="sumCutoff">{{ $preview['checkin_cutoff'] }}</strong></span>
            </div>
            <div class="rule-item">
                <i class="fas fa-ban" style="color:var(--red)"></i>
                <span>Blocked after: <strong id="sumBlock">{{ $preview['checkin_cutoff'] }}</strong></span>
            </div>
            <div class="rule-item">
                <i class="fas fa-moon" style="color:var(--accent)"></i>
                <span>Next-day window: 12:00 AM – <strong id="sumNextDay">{{ $preview['next_day_end'] }}</strong></span>
            </div>
            <div class="rule-item">
                <i class="fas fa-comment" style="color:var(--cyan)"></i>
                <span>Checkout feedback: <strong>{{ $preview['feedback_req'] ? 'Required' : 'Optional' }}</strong></span>
            </div>
        </div>

    </div>
</div>

@push('styles')
<style>
.settings-layout     { display:grid; grid-template-columns:1fr 380px; gap:1.25rem; align-items:start; }
@media(max-width:960px){ .settings-layout { grid-template-columns:1fr; } }

.settings-form-panel { }

.setting-group {
    padding:1.25rem 0;
    border-bottom:1px solid var(--border);
}
.setting-group:last-of-type { border-bottom:none; }

.setting-label-row {
    display:flex; justify-content:space-between; align-items:flex-start;
    margin-bottom:.75rem; gap:1rem;
}
.setting-label       { font-weight:700; font-size:14px; margin-bottom:.2rem; }
.setting-desc        { font-size:12px; color:var(--text-3); line-height:1.5; }
.setting-current     { font-family:var(--mono); font-size:13px; color:var(--accent); white-space:nowrap; }

.time-input-wrap     { display:flex; align-items:center; gap:.75rem; }
.time-icon           { font-size:18px; width:22px; text-align:center; }
.time-input {
    background:var(--bg-3); border:1px solid var(--border); color:var(--text);
    border-radius:var(--radius-sm); padding:.6rem .75rem;
    font-family:var(--mono); font-size:16px; font-weight:600;
    width:140px;
    transition:border-color .2s;
}
.time-input:focus { outline:none; border-color:var(--accent); }
.time-preview { font-size:13px; color:var(--text-3); }

/* Toggle */
.toggle-setting-row  { display:flex; align-items:center; justify-content:space-between; gap:1rem; }
.big-toggle          { display:flex; align-items:center; gap:.6rem; cursor:pointer; flex-shrink:0; }
.big-toggle input    { display:none; }
.big-toggle-track {
    width:52px; height:28px; background:var(--bg-3); border:1px solid var(--border);
    border-radius:14px; position:relative; transition:background .25s;
}
.big-toggle-thumb {
    width:20px; height:20px; background:var(--text-3); border-radius:50%;
    position:absolute; top:3px; left:3px; transition:all .25s;
}
.big-toggle input:checked ~ .big-toggle-track { background:var(--accent); border-color:var(--accent); }
.big-toggle input:checked ~ .big-toggle-track .big-toggle-thumb { transform:translateX(24px); background:#fff; }
.big-toggle-label { font-weight:700; font-size:13px; min-width:60px; }

.btn-save {
    display:flex; align-items:center; gap:.5rem;
    background:linear-gradient(135deg,var(--accent),var(--accent-2));
    color:#fff; border:none; border-radius:var(--radius-sm);
    padding:.8rem 1.5rem; font-size:15px; font-weight:700; cursor:pointer;
    margin-top:1.5rem; transition:all .2s;
}
.btn-save:hover { transform:translateY(-1px); box-shadow:0 8px 24px var(--accent)40; }

/* Clock panel */
.clock-panel    { text-align:center; padding:1.5rem; }
.big-clock      { font-family:var(--mono); font-size:40px; font-weight:800; letter-spacing:.05em; color:var(--text); line-height:1; margin-bottom:.35rem; }
.clock-date     { font-size:13px; color:var(--text-3); margin-bottom:.5rem; }
.clock-status   { display:inline-block; padding:.3rem .9rem; border-radius:20px; font-size:13px; font-weight:700; }
.clock-status.on-time   { background:var(--green)20; color:var(--green); }
.clock-status.late      { background:var(--yellow)20; color:var(--yellow); }
.clock-status.blocked   { background:var(--red)20; color:var(--red); }
.clock-status.next-day  { background:var(--accent)20; color:var(--accent); }

/* Timeline */
.timeline-wrap  { height:44px; background:var(--bg-3); border-radius:var(--radius-sm); overflow:hidden; position:relative; margin-bottom:.75rem; }
.tl-segment     { position:absolute; top:0; bottom:0; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; }
.tl-now-line    { position:absolute; top:0; bottom:0; width:2px; background:#fff; opacity:.9; }
.tl-now-label   { position:absolute; bottom:-20px; font-size:10px; color:var(--text-2); transform:translateX(-50%); white-space:nowrap; }
.timeline-legend{ display:flex; gap:1rem; flex-wrap:wrap; font-size:11px; color:var(--text-2); margin-top:1.5rem; }
.dot            { display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:.3rem; }
.dot-green  { background:var(--green); }
.dot-yellow { background:var(--yellow); }
.dot-red    { background:var(--red); }
.dot-purple { background:var(--accent); }

/* Rules */
.rules-panel { }
.rule-item   { display:flex; align-items:center; gap:.6rem; padding:.5rem 0; border-bottom:1px solid var(--border)60; font-size:13px; }
.rule-item:last-child { border-bottom:none; }

.badge-late  { display:inline-block; background:var(--yellow)25; color:var(--yellow); font-size:10px; font-weight:700; padding:1px 5px; border-radius:3px; }
</style>
@endpush

@push('scripts')
<script>
// ── Helpers ──────────────────────────────────────────────────────────────────
function timeToMinutes(t) {
    const [h, m] = t.split(':').map(Number);
    return h * 60 + m;
}
function minutesToDisplay(m) {
    const h   = Math.floor(m / 60) % 24;
    const min = m % 60;
    const ampm = h >= 12 ? 'PM' : 'AM';
    const h12  = h % 12 || 12;
    return `${String(h12).padStart(2,'0')}:${String(min).padStart(2,'0')} ${ampm}`;
}

// ── Live clock & status ───────────────────────────────────────────────────────
function getSettings() {
    return {
        start:   document.querySelector('[name=office_start_time]').value   || '17:00',
        late:    document.querySelector('[name=late_threshold_time]').value  || '17:30',
        cutoff:  document.querySelector('[name=checkin_cutoff_time]').value  || '18:00',
        nextDay: document.querySelector('[name=next_day_window_end]').value  || '02:00',
    };
}

function updateClock() {
    const now  = new Date();
    const h    = String(now.getHours()).padStart(2,'0');
    const m    = String(now.getMinutes()).padStart(2,'0');
    const s    = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('bigClock').textContent = `${h}:${m}:${s}`;

    document.getElementById('clockDate').textContent = now.toLocaleDateString('en-PK', {
        weekday:'long', year:'numeric', month:'long', day:'numeric'
    });

    const nowMin = now.getHours() * 60 + now.getMinutes();
    const s2     = getSettings();
    const lateMin   = timeToMinutes(s2.late);
    const cutoffMin = timeToMinutes(s2.cutoff);
    const nextMin   = timeToMinutes(s2.nextDay);
    const midnight  = 0;

    const statusEl = document.getElementById('clockStatus');
    let statusText, statusClass;

    if (now.getHours() < timeToMinutes(s2.nextDay) / 60) {
        statusText  = '🌙 Next-day mark window';
        statusClass = 'next-day';
    } else if (nowMin < lateMin) {
        statusText  = '✅ On-time check-in window';
        statusClass = 'on-time';
    } else if (nowMin < cutoffMin) {
        statusText  = '⚠️ Late check-in zone';
        statusClass = 'late';
    } else {
        statusText  = '🚫 Check-in blocked';
        statusClass = 'blocked';
    }

    statusEl.textContent = statusText;
    statusEl.className   = 'clock-status ' + statusClass;
}

// ── Timeline renderer ─────────────────────────────────────────────────────────
function renderTimeline() {
    const s2      = getSettings();
    const total   = 24 * 60; // minutes in a day
    const wrap    = document.getElementById('timelineWrap');
    if (!wrap) return;

    const startMin  = timeToMinutes(s2.start);
    const lateMin   = timeToMinutes(s2.late);
    const cutoffMin = timeToMinutes(s2.cutoff);
    const ndEnd     = timeToMinutes(s2.nextDay);  // after midnight

    // Night before midnight
    // Next-day window: 0 → ndEnd
    // Off: ndEnd → startMin
    // On-time: startMin → lateMin
    // Late: lateMin → cutoffMin
    // Blocked: cutoffMin → midnight

    const segments = [
        { from: 0,          to: ndEnd,     color: 'var(--accent)', opacity: .5,  label: 'Next-day' },
        { from: ndEnd,      to: startMin,  color: 'var(--bg)',     opacity: 1,   label: '' },
        { from: startMin,   to: lateMin,   color: 'var(--green)',  opacity: .55, label: 'On-time' },
        { from: lateMin,    to: cutoffMin, color: 'var(--yellow)', opacity: .55, label: 'Late' },
        { from: cutoffMin,  to: 1440,      color: 'var(--red)',    opacity: .35, label: 'Blocked' },
    ];

    let html = '';
    segments.forEach(seg => {
        const left  = (seg.from / total * 100).toFixed(2);
        const width = ((seg.to - seg.from) / total * 100).toFixed(2);
        if (width <= 0) return;
        html += `<div class="tl-segment" style="left:${left}%;width:${width}%;background:${seg.color};opacity:${seg.opacity}">${seg.label}</div>`;
    });

    // Now-line
    const now    = new Date();
    const nowMin = now.getHours() * 60 + now.getMinutes();
    const nowPct = (nowMin / total * 100).toFixed(2);
    html += `<div class="tl-now-line" style="left:${nowPct}%"><div class="tl-now-label">Now</div></div>`;

    wrap.innerHTML = html;

    // Update summary text
    document.getElementById('sumLate').textContent     = minutesToDisplay(lateMin);
    document.getElementById('sumLateFrom').textContent  = minutesToDisplay(lateMin);
    document.getElementById('sumCutoff').textContent   = minutesToDisplay(cutoffMin);
    document.getElementById('sumBlock').textContent    = minutesToDisplay(cutoffMin);
    document.getElementById('sumNextDay').textContent  = minutesToDisplay(ndEnd);
}

// ── 12h preview labels under inputs ──────────────────────────────────────────
function update12hPreviews() {
    const map = {
        'office_start_time':   'preview_start',
        'late_threshold_time': 'preview_late',
        'checkin_cutoff_time': 'preview_cutoff',
        'next_day_window_end': 'preview_nextday',
    };
    for (const [name, id] of Object.entries(map)) {
        const el  = document.querySelector(`[name="${name}"]`);
        const out = document.getElementById(id);
        if (!el || !out) continue;
        const [h, m] = el.value.split(':').map(Number);
        const ampm   = h >= 12 ? 'PM' : 'AM';
        const h12    = h % 12 || 12;
        out.textContent = `= ${h12}:${String(m).padStart(2,'0')} ${ampm}`;
        el.addEventListener('input', () => {
            const [hh, mm] = el.value.split(':').map(Number);
            const ap = hh >= 12 ? 'PM' : 'AM';
            out.textContent = `= ${hh%12||12}:${String(mm).padStart(2,'0')} ${ap}`;
            renderTimeline();
        });
    }
}

// ── Feedback toggle label ─────────────────────────────────────────────────────
document.getElementById('feedbackToggle')?.addEventListener('change', function() {
    document.getElementById('feedbackLabel').textContent = this.checked ? 'Required' : 'Optional';
});

// ── Init ─────────────────────────────────────────────────────────────────────
update12hPreviews();
renderTimeline();
setInterval(() => { updateClock(); renderTimeline(); }, 1000);
updateClock();
</script>
@endpush

@endsection
