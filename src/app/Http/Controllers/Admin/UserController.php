<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Usuarios del personal — Stitch 16 (RF-AUT-05, RF-AUT-06, RN-61, RN-62).
 * Los clientes se registran solos y no aparecen aquí.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->where('role', '!=', UserRole::Customer)
            ->when(
                in_array($request->query('role'), ['admin', 'staff', 'courier'], true),
                fn ($q) => $q->where('role', $request->query('role'))
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(config('delivery.per_page'))
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', ['user' => new User(['role' => UserRole::Staff])]);
    }

    public function store(StaffUserRequest $request): RedirectResponse
    {
        // tenant_id lo pone BelongsToTenant; la contraseña se hashea por el cast.
        $user = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $user->role = UserRole::from($request->input('role'));
        $user->is_active = true;
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('status', __('Usuario :name creado', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        abort_if($user->role === UserRole::Customer, 404);
        Gate::authorize('update', $user);

        return view('admin.users.form', compact('user'));
    }

    public function update(StaffUserRequest $request, User $user): RedirectResponse
    {
        abort_if($user->role === UserRole::Customer, 404);

        $user->fill($request->safe()->only(['name', 'email', 'phone']));
        $user->role = UserRole::from($request->input('role'));

        if ($request->filled('password')) {
            $user->password = $request->input('password');
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('status', __('Usuario actualizado'));
    }

    /**
     * RN-62: desactivar en vez de borrar (conserva el historial de pedidos).
     * RN-61: nunca el último admin activo.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->is_active) {
            Gate::authorize('deactivate', $user);
        } else {
            Gate::authorize('update', $user);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', $user->is_active
            ? __(':name activado', ['name' => $user->name])
            : __(':name desactivado', ['name' => $user->name]));
    }
}
