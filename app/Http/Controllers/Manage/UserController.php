<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $isOwner = $actor->hasRole(UserRole::OWNER);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(UserRole::ALL)],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $roleFilter = isset($validated['role']) ? trim($validated['role']) : '';

        $query = User::query()->with('role');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if ($roleFilter !== '') {
            $query->whereHas('role', fn ($rq) => $rq->where('slug', $roleFilter));
        }

        $users = $query
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->roleSlug(),
                'role_label' => $u->roleLabel(),
                'created_at' => $u->created_at?->toIso8601String(),
                'is_self' => $u->id === $actor->id,
                'can_edit_role' => $isOwner
                    ? true
                    : ! in_array($u->roleSlug(), [UserRole::OWNER, UserRole::ADMIN], true),
            ]);

        $assignableRoles = $isOwner
            ? UserRole::ALL
            : [UserRole::STAFF, UserRole::CUSTOMER];

        return Inertia::render('Manage/Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
            ],
            'assignableRoles' => array_map(
                fn (string $slug) => ['slug' => $slug, 'label' => UserRole::label($slug)],
                $assignableRoles
            ),
            'allRoles' => array_map(
                fn (string $slug) => ['slug' => $slug, 'label' => UserRole::label($slug)],
                UserRole::ALL
            ),
            'isOwner' => $isOwner,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $allowedRoles = $actor->hasRole(UserRole::OWNER)
            ? UserRole::ALL
            : [UserRole::STAFF, UserRole::CUSTOMER];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::in($allowedRoles)],
        ]);

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
        ]);
        $user->assignRole($validated['role']);

        ActivityLogger::record(
            $actor,
            'user.created',
            "Created account {$user->email} with role {$validated['role']}.",
            $user,
            ['role' => $validated['role']]
        );

        return back()->with('status', "Account created for {$user->name} ({$user->roleLabel()}).");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $isOwner = $actor->hasRole(UserRole::OWNER);
        $currentRole = $user->roleSlug();

        // Admin cannot modify Owner or other Admin accounts, nor assign Owner/Admin roles.
        if (! $isOwner && in_array($currentRole, [UserRole::OWNER, UserRole::ADMIN], true)) {
            abort(403, 'Only owners can modify Owner or Admin accounts.');
        }

        $allowedRoles = $isOwner
            ? UserRole::ALL
            : [UserRole::STAFF, UserRole::CUSTOMER];

        $validated = $request->validate([
            'role' => ['required', Rule::in($allowedRoles)],
        ]);

        $nextRole = $validated['role'];

        if ($currentRole === UserRole::OWNER && $nextRole !== UserRole::OWNER) {
            if ($user->id === $actor->id) {
                return back()->with('error', 'You cannot remove your own Owner role.');
            }

            $ownerCount = User::query()
                ->whereHas('role', fn ($q) => $q->where('slug', UserRole::OWNER))
                ->count();

            if ($ownerCount <= 1) {
                return back()->with('error', 'Cafien must retain at least one Owner account.');
            }
        }

        $user->assignRole($nextRole);

        ActivityLogger::record(
            $actor,
            'user.role_updated',
            "Changed role for {$user->email} from ".($currentRole ?? 'none')." to {$nextRole}.",
            $user,
            ['from' => $currentRole, 'to' => $nextRole]
        );

        return back()->with('status', "Updated role for {$user->name} to {$user->roleLabel()}.");
    }
}
