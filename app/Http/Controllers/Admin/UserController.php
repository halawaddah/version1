<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    private const FILTERABLE_COLUMNS = [
        'username',
        'email',
        'role',
        'status',
    ];

    private const FILTER_OPERATORS = [
        'contains',
        'equals',
        'starts_with',
        'ends_with',
    ];

    public function index(Request $request): View
    {
        $users = User::query()
            ->when(
                $this->hasValidFilter($request),
                fn (Builder $query) => $this->applyFilter($query, $request)
            )
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'columns' => self::FILTERABLE_COLUMNS,
            'operators' => self::FILTER_OPERATORS,
        ]);
    }

    public function create(): View
    {
        $roles = Role::query()
            ->orderBy('name')
            ->get();

        return view('admin.users.create', [
            'roles' => $roles,
        ]);
    }

    public function store(
        StoreUserRequest $request
    ): RedirectResponse {
        User::create(
            $request->validated()
        );

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User created successfully.'
            );
    }

    public function edit(User $user): View
    {
        $roles = Role::query()
            ->orderBy('name')
            ->get();

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => $roles,
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user
    ): RedirectResponse {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User updated successfully.'
            );
    }

    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return redirect()
                ->route('admin.users.index')
                ->with(
                    'error',
                    'You cannot delete your own account.'
                );
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User deleted successfully.'
            );
    }

    private function hasValidFilter(Request $request): bool
    {
        return $request->filled('column')
            && $request->filled('operator')
            && $request->filled('value')
            && in_array(
                $request->string('column')->toString(),
                self::FILTERABLE_COLUMNS,
                true
            )
            && in_array(
                $request->string('operator')->toString(),
                self::FILTER_OPERATORS,
                true
            );
    }

    private function applyFilter(
        Builder $query,
        Request $request
    ): Builder {
        $column = $request->string('column')->toString();
        $operator = $request->string('operator')->toString();
        $value = $request->string('value')->toString();

        return match ($operator) {
            'equals' => $query->where(
                $column,
                $value
            ),

            'starts_with' => $query->where(
                $column,
                'like',
                "{$value}%"
            ),

            'ends_with' => $query->where(
                $column,
                'like',
                "%{$value}"
            ),

            default => $query->where(
                $column,
                'like',
                "%{$value}%"
            ),
        };
    }
}
