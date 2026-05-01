<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index()
    {
        $teams = Team::withCount('users')
            ->withTrashed()
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.teams.index', compact('teams'));
    }

    public function create()
    {
        return view('admin.teams.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100|unique:teams,name',
            'description' => 'nullable|string|max:255',
            'color'       => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        Team::create($validated);

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team successfully created.');
    }

    public function edit(Team $team)
    {
        return view('admin.teams.edit', compact('team'));
    }

    public function update(Request $request, Team $team)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100|unique:teams,name,' . $team->id,
            'description' => 'nullable|string|max:255',
            'color'       => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'is_active'   => 'boolean',
        ]);

        $team->update($validated);

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team updated successfully.');
    }

    /**
     * Soft delete (hide from active lists but keep data).
     */
    public function destroy(Team $team)
    {
        // Unassign users before soft deleting
        $team->users()->update(['team_id' => null]);
        $team->delete();

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team soft-deleted. Users unassigned.');
    }

    /**
     * Restore a soft-deleted team.
     */
    public function restore(int $id)
    {
        $team = Team::withTrashed()->findOrFail($id);
        $team->restore();

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team restored.');
    }

    /**
     * Permanently delete.
     */
    public function forceDelete(int $id)
    {
        $team = Team::withTrashed()->findOrFail($id);
        $team->forceDelete();

        return redirect()->route('admin.teams.index')
            ->with('success', 'Team permanently deleted.');
    }

    /**
     * Toggle active/inactive.
     */
    public function toggle(Team $team)
    {
        $team->update(['is_active' => !$team->is_active]);

        return back()->with('success', 'Team status updated.');
    }
}
