@extends('layouts.app')
@section('title', isset($team) ? 'Edit Team' : 'Create Team')
@section('page-title', isset($team) ? 'Edit Team' : 'Create New Team')

@section('content')
<div class="form-page">
    <div class="form-card">
        <form action="{{ isset($team) ? route('admin.teams.update', $team) : route('admin.teams.store') }}" method="POST">
            @csrf
            @if(isset($team)) @method('PUT') @endif

            <div class="form-group">
                <label>Team Name <span class="required">*</span></label>
                <input type="text" name="name" value="{{ old('name', $team->name ?? '') }}"
                    placeholder="e.g. Development, Sales, HR" required maxlength="100">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label>Description</label>
                <input type="text" name="description" value="{{ old('description', $team->description ?? '') }}"
                    placeholder="Brief description of this team" maxlength="255">
            </div>

            <div class="form-group">
                <label>Team Color <span class="required">*</span></label>
                <div class="color-picker-row">
                    <input type="color" name="color" value="{{ old('color', $team->color ?? '#3B82F6') }}" id="colorPicker">
                    <input type="text" id="colorHex" value="{{ old('color', $team->color ?? '#3B82F6') }}" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" placeholder="#3B82F6">
                </div>
                @error('color') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            @if(isset($team))
            <div class="form-group">
                <label>Status</label>
                <label class="switch-label">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $team->is_active) ? 'checked' : '' }}>
                    <span class="switch-track"></span>
                    Active
                </label>
            </div>
            @endif

            <div class="form-actions">
                <a href="{{ route('admin.teams.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    {{ isset($team) ? 'Update Team' : 'Create Team' }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const picker = document.getElementById('colorPicker');
    const hex    = document.getElementById('colorHex');
    picker.addEventListener('input', () => { hex.value = picker.value; });
    hex.addEventListener('input', () => {
        if (/^#[0-9A-Fa-f]{6}$/.test(hex.value)) picker.value = hex.value;
    });
</script>
@endpush
@endsection
