@extends('layouts.app')
@section('title', 'Office Holidays')
@section('page-title', 'Office Holidays')

@section('content')
<div class="two-col-layout">

    {{-- ── Add Holiday Form ──────────────────────────────────────────────── --}}
    <div class="panel">
        <div class="panel-header"><div class="panel-title">Add New Holiday</div></div>
        <form action="{{ route('admin.holidays.store') }}" method="POST" class="compact-form">
            @csrf
            <div class="form-group">
                <label>Holiday Name <span class="required">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Eid ul Fitr" required maxlength="100">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-group">
                <label>Date <span class="required">*</span></label>
                <input type="date" name="date" value="{{ old('date') }}" required>
                @error('date') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-group">
                <label>Description</label>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Optional note..." maxlength="255">
            </div>
            <button type="submit" class="btn-primary">Add Holiday</button>
        </form>
    </div>

    {{-- ── Holidays List ─────────────────────────────────────────────────── --}}
    <div class="panel panel-tall">
        <div class="panel-header"><div class="panel-title">All Holidays</div></div>
        <div class="holidays-list">
            @forelse($holidays as $holiday)
                <div class="holiday-item {{ !$holiday->is_active ? 'holiday-disabled' : '' }}">
                    <div class="holiday-date-block">
                        <span class="hol-month">{{ $holiday->date->format('M') }}</span>
                        <span class="hol-day">{{ $holiday->date->format('d') }}</span>
                        <span class="hol-year">{{ $holiday->date->format('Y') }}</span>
                    </div>
                    <div class="holiday-body">
                        <div class="holiday-name">{{ $holiday->name }}</div>
                        @if($holiday->description)
                            <div class="holiday-desc">{{ $holiday->description }}</div>
                        @endif
                        <div class="holiday-meta">Added by {{ $holiday->creator?->name ?? 'System' }}</div>
                    </div>
                    <div class="holiday-controls">
                        {{-- Toggle on/off --}}
                        <form action="{{ route('admin.holidays.toggle', $holiday) }}" method="POST" style="display:inline">
                            @csrf
                            <button type="submit" class="toggle-btn {{ $holiday->is_active ? 'toggle-on' : 'toggle-off' }}"
                                title="{{ $holiday->is_active ? 'Click to disable' : 'Click to enable' }}">
                                <i class="fas fa-{{ $holiday->is_active ? 'eye' : 'eye-slash' }}"></i>
                                {{ $holiday->is_active ? 'ON' : 'OFF' }}
                            </button>
                        </form>
                        {{-- Delete --}}
                        <form action="{{ route('admin.holidays.destroy', $holiday) }}" method="POST" onsubmit="return confirm('Delete this holiday?')" style="display:inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-sm btn-delete" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="empty-state">Koi holiday set nahi ki gayi. Upar se add karein!</div>
            @endforelse
        </div>
        {{ $holidays->links() }}
    </div>

</div>
@endsection
