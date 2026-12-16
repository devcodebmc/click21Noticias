<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:180'],
        ]);
        $search = trim($validated['q'] ?? '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($matches) use ($search): void {
                    $matches->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User,
            'roles' => User::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = User::create($validated);
        ActivityLogger::record('user.created', $user, [
            'role' => ['from' => null, 'to' => $user->role],
        ]);

        return redirect()->route('admin.users.index')->with('success', 'El perfil se creó correctamente.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => User::ROLES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:254',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        if ($request->user()->is($user) && $validated['role'] !== 'admin') {
            return back()->withErrors([
                'role' => 'No puedes cambiar tu propio perfil de administrador.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        if ($user->hasRole('admin')
            && $validated['role'] !== 'admin'
            && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors([
                'role' => 'Debe existir al menos un perfil administrador.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);
        $changes = [];

        foreach (['name', 'email', 'role'] as $field) {
            if ($before[$field] !== $user->{$field}) {
                $changes[$field] = ['from' => $before[$field], 'to' => $user->{$field}];
            }
        }

        ActivityLogger::record('user.updated', $user, $changes);

        return redirect()->route('admin.users.index')->with('success', 'El perfil se actualizó correctamente.');
    }
}
