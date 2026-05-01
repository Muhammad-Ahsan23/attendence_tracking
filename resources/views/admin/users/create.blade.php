@extends('layouts.app')
@section('title', isset($user) ? 'Edit Employee' : 'Add Employee')
@section('page-title', isset($user) ? 'Edit Employee' : 'Add New Employee')

@section('content')
<div class="form-page" style="max-width:600px">
    <div class="form-card">
        <form action="{{ isset($user) ? route('admin.users.update',$user) : route('admin.users.store') }}" method="POST">
            @csrf
            @if(isset($user)) @method('PUT') @endif

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group" style="grid-column:1/-1">
                    <label>Full Name <span class="required">*</span></label>
                    <input type="text" name="name" value="{{ old('name',$user->name??'') }}" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" value="{{ old('email',$user->email??'') }}" required>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label>Employee ID</label>
                    <input type="text" name="employee_id" value="{{ old('employee_id',$user->employee_id??'') }}" placeholder="EMP-001">
                    @error('employee_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label>Password {{ isset($user) ? '(leave blank to keep)' : '*' }}</label>
                    <input type="password" name="password" {{ isset($user) ? '' : 'required' }} placeholder="Min 8 characters">
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="{{ old('phone',$user->phone??'') }}" placeholder="+92 300 0000000">
                </div>

                <div class="form-group">
                    <label>Team</label>
                    <select name="team_id">
                        <option value="">No Team</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}"
                                {{ old('team_id',$user->team_id??'') == $team->id ? 'selected':'' }}>
                                {{ $team->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>Role <span class="required">*</span></label>
                    <select name="role" required>
                        <option value="employee" {{ old('role',$user->role??'employee') === 'employee' ? 'selected':'' }}>Employee</option>
                        <option value="admin"    {{ old('role',$user->role??'') === 'admin' ? 'selected':'' }}>Admin</option>
                    </select>
                </div>

                @if(isset($user))
                <div class="form-group">
                    <label>Status</label>
                    <label class="switch-label">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active',$user->is_active) ? 'checked':'' }}>
                        <span class="switch-track"></span>
                        Active
                    </label>
                </div>
                @endif
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    {{ isset($user) ? 'Update Employee' : 'Create Employee' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
