<?php

namespace App\Http\Controllers;

use App\Enum\Role;
use App\Models\User;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'role' => Enums::present($u->role),
                'is_active' => (int) $u->status === 1,
                'is_super_admin' => $u->is_super_admin,
                'last_login_at' => $u->last_login_at?->toDateTimeString(),
            ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'options' => [
                'roles' => array_map(
                    fn (Role $case) => Enums::present($case) + ['description' => $case->description()],
                    Role::cases(),
                ),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'status' => 1,
        ]);

        return back()->with('success', __('users.flash.created'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_super_admin && ! $request->user()->is_super_admin, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        // Nobody can demote or deactivate their own account.
        if ($user->is($request->user())) {
            $data['role'] = $user->role->value;
            $data['is_active'] = true;
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'status' => $data['is_active'] ? 1 : 0,
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('success', __('users.flash.updated'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()) || $user->is_super_admin, 403);

        $user->delete();

        return back()->with('success', __('users.flash.archived'));
    }
}
