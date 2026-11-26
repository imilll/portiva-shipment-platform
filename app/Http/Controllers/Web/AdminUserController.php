<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        return view('admin.users', [
            'users' => $query->orderBy('role')->orderBy('name')->paginate(15)->withQueryString(),
            'roles' => User::ROLES,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $user = User::create($data);

        $this->auditLogService->log(
            $request->user(),
            'USER_CREATED',
            'User',
            $user->id,
            $user->email,
            null,
            ['role' => $user->role, 'is_active' => $user->is_active]
        );

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} created with role {$user->role}.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $old = $user->only(['name', 'email', 'role', 'company_name', 'is_active']);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($user->id === $request->user()->id && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'You cannot downgrade your own Administrator role.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        $this->auditLogService->log(
            $request->user(),
            'USER_UPDATED',
            'User',
            $user->id,
            $user->email,
            $old,
            $user->only(['name', 'email', 'role', 'company_name', 'is_active'])
        );

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} updated.");
    }
}
