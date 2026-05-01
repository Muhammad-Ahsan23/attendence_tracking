@extends('layouts.app')
@section('title', 'Teams Management')
@section('page-title', 'Teams Management')

@section('content')
<div class="page-header">
    <h2>Teams</h2>
    <a href="{{ route('admin.teams.create') }}" class="btn-primary"><i class="fas fa-plus"></i> New Team</a>
</div>

<div class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Team</th>
                    <th>Description</th>
                    <th>Members</th>
                    <th>Status</th>
                    <th>Deleted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($teams as $team)
                    <tr class="{{ $team->trashed() ? 'row-deleted' : '' }}">
                        <td>
                            <div class="team-name-cell">
                                <div class="color-dot" style="background:{{ $team->color }}"></div>
                                <strong>{{ $team->name }}</strong>
                            </div>
                        </td>
                        <td>{{ $team->description ?? '—' }}</td>
                        <td><span class="count-badge">{{ $team->users_count }}</span></td>
                        <td>
                            @if(!$team->trashed())
                                <form action="{{ route('admin.teams.toggle', $team) }}" method="POST" style="display:inline">
                                    @csrf
                                    <button type="submit" class="toggle-btn {{ $team->is_active ? 'toggle-on' : 'toggle-off' }}">
                                        {{ $team->is_active ? '✓ Active' : '✗ Inactive' }}
                                    </button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $team->deleted_at ? $team->deleted_at->format('d M Y') : '—' }}</td>
                        <td class="actions-cell">
                            @if(!$team->trashed())
                                <a href="{{ route('admin.teams.edit', $team) }}" class="btn-sm btn-edit"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('admin.teams.destroy', $team) }}" method="POST" onsubmit="return confirm('Soft delete karein? Users unassign ho jayenge.')" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="btn-sm btn-delete"><i class="fas fa-trash"></i></button>
                                </form>
                            @else
                                <form action="{{ route('admin.teams.restore', $team->id) }}" method="POST" style="display:inline">
                                    @csrf
                                    <button class="btn-sm btn-restore"><i class="fas fa-undo"></i> Restore</button>
                                </form>
                                <form action="{{ route('admin.teams.force-delete', $team->id) }}" method="POST" onsubmit="return confirm('Permanently delete? This cannot be undone!')" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="btn-sm btn-danger"><i class="fas fa-times"></i> Delete Forever</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Koi team nahi mili. Pehli team create karein!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $teams->links() }}
</div>
@endsection
