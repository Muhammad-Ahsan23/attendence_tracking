<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('team')->where('role', 'employee');

        if ($request->filled('team_id')) {
            $query->where('team_id', $request->team_id);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('employee_id', 'like', '%' . $request->search . '%');
            });
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();
        $teams = Team::active()->pluck('name', 'id');

        return view('admin.users.index', compact('users', 'teams'));
    }

    public function create()
    {
        $teams = Team::active()->get();
        return view('admin.users.create', compact('teams'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'email'       => 'required|email|unique:users,email',
            'password'    => ['required', Password::min(8)],
            'employee_id' => 'nullable|string|unique:users,employee_id',
            'team_id'     => 'nullable|exists:teams,id',
            'phone'       => 'nullable|string|max:20',
            'role'        => 'required|in:admin,employee',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        User::create($validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'Employee create ho gaya.');
    }

    public function edit(User $user)
    {
        $teams = Team::active()->get();
        return view('admin.users.edit', compact('user', 'teams'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'email'       => 'required|email|unique:users,email,' . $user->id,
            'employee_id' => 'nullable|string|unique:users,employee_id,' . $user->id,
            'team_id'     => 'nullable|exists:teams,id',
            'phone'       => 'nullable|string|max:20',
            'role'        => 'required|in:admin,employee',
            'is_active'   => 'boolean',
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => [Password::min(8)]]);
            $validated['password'] = Hash::make($request->password);
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'Employee updated.');
    }

    public function toggleStatus(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activate' : 'deactivate';
        return back()->with('success', "Employee {$status} ho gaya.");
    }

    public function destroy(User $user)
    {
        $user->delete();
        return back()->with('success', 'Employee deleted.');
    }
}
