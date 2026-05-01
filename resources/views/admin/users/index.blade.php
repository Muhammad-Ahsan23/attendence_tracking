@extends('layouts.app')
@section('title', 'Employees')
@section('page-title', 'Employees')

@section('content')

{{-- Filters --}}
<div class="panel" style="padding:.75rem 1.25rem;margin-bottom:1rem">
    <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end">
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">SEARCH</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, ID..." style="min-width:180px">
        </div>
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">TEAM</label>
            <select name="team_id">
                <option value="">All Teams</option>
                @foreach($teams as $id => $name)
                    <option value="{{ $id }}" {{ request('team_id') == $id ? 'selected':'' }}>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block;font-size:11px;font-weight:600;color:var(--text-3);margin-bottom:.3rem">STATUS</label>
            <select name="status">
                <option value="">All</option>
                <option value="active"   {{ request('status')=='active'   ? 'selected':'' }}>Active</option>
                <option value="inactive" {{ request('status')=='inactive' ? 'selected':'' }}>Inactive</option>
            </select>
        </div>
        <button type="submit" class="btn-primary">Filter</button>
        <a href="{{ route('admin.users.index') }}" class="btn-secondary">Reset</a>
    </form>
</div>

<div class="panel">
    <div class="panel-header">
        <div class="panel-title">Employees ({{ $users->total() }})</div>
        <a href="{{ route('admin.users.create') }}" class="btn-primary"><i class="fas fa-plus"></i> Add Employee</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>ID</th>
                    <th>Team</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="emp-cell">
                                <div class="emp-avatar">{{ substr($user->name,0,1) }}</div>
                                <div>
                                    <div style="font-weight:600">{{ $user->name }}</div>
                                    <div style="font-size:11px;color:var(--text-3)">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td style="font-family:var(--mono);font-size:12px">{{ $user->employee_id ?? '—' }}</td>
                        <td>
                            @if($user->team)
                                <span class="team-tag" style="background:{{ $user->team->color }}20;color:{{ $user->team->color }}">
                                    {{ $user->team->name }}
                                </span>
                            @else <span style="color:var(--text-3)">—</span>
                            @endif
                        </td>
                        <td>{{ $user->phone ?? '—' }}</td>
                        <td>
                            <span class="status-badge {{ $user->role === 'admin' ? 'status-info' : 'status-secondary' }}">
                                {{ ucfirst($user->role) }}
                            </span>
                        </td>
                        <td>
                            <form action="{{ route('admin.users.toggle', $user) }}" method="POST" style="display:inline">
                                @csrf
                                <button type="submit" class="toggle-btn {{ $user->is_active ? 'toggle-on':'toggle-off' }}">
                                    {{ $user->is_active ? '✓ Active' : '✗ Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="actions-cell">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn-sm btn-edit"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                  onsubmit="return confirm('Delete {{ $user->name }}?')" style="display:inline">
                                @csrf @method('DELETE')
                                <button class="btn-sm btn-delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">Koi employee nahi mila.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
@endsection
