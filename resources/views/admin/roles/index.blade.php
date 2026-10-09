<x-app-layout>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Roles & Permissions
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Manage system roles and review their assigned permissions.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- ========================================================= --}}
            {{-- Messages --}}
            {{-- ========================================================= --}}

            @if(session('success'))
                <div
                    class="mb-6 rounded-xl border border-emerald-200
                           bg-emerald-50 px-5 py-4 text-sm font-medium
                           text-emerald-700"
                >
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div
                    class="mb-6 rounded-xl border border-red-200
                           bg-red-50 px-5 py-4 text-sm font-medium
                           text-red-700"
                >
                    {{ session('error') }}
                </div>
            @endif


            {{-- ========================================================= --}}
            {{-- Page Intro --}}
            {{-- ========================================================= --}}

            <div
                class="mb-8 flex flex-col gap-4
                       sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="text-xl font-bold text-slate-900">
                        System Roles
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Each role defines what actions a user can perform in the system.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">

                    {{-- Add Role --}}
                    @if(auth()->user()->hasPermission('roles.manage'))
                        <a
                            href="{{ route('admin.roles.create') }}"
                            class="inline-flex items-center justify-center gap-2
                                   rounded-xl bg-indigo-600 px-5 py-2.5
                                   text-sm font-semibold text-white
                                   transition hover:bg-indigo-700"
                        >
                            <span>+</span>
                            Add Role
                        </a>
                    @endif

                    {{-- Manage Permissions --}}
                    @if(auth()->user()->hasPermission('permissions.manage'))
                        <a
                            href="{{ route('admin.permissions.index') }}"
                            class="inline-flex items-center justify-center gap-2
                                   rounded-xl border border-slate-200
                                   bg-white px-5 py-2.5
                                   text-sm font-semibold text-slate-700
                                   transition hover:bg-slate-50"
                        >
                            <span>⚙</span>
                            Manage Permissions
                        </a>
                    @endif

                </div>
            </div>


            {{-- ========================================================= --}}
            {{-- Roles Summary --}}
            {{-- ========================================================= --}}

            <div class="mb-8 grid gap-4 sm:grid-cols-3">

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-sm font-medium text-slate-500">
                        Total Roles
                    </div>

                    <div class="mt-2 text-3xl font-bold text-slate-900">
                        {{ $roles->count() }}
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-sm font-medium text-slate-500">
                        Total Permissions
                    </div>

                    <div class="mt-2 text-3xl font-bold text-slate-900">
                        {{ $roles->flatMap->permissions->unique('id')->count() }}
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-sm font-medium text-slate-500">
                        RBAC Status
                    </div>

                    <div
                        class="mt-2 inline-flex items-center gap-2
                               rounded-full bg-emerald-50 px-3 py-1
                               text-sm font-semibold text-emerald-700"
                    >
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Active
                    </div>
                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- Roles Cards --}}
            {{-- ========================================================= --}}

            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">

                @forelse($roles as $role)

                    <div
                        class="flex flex-col overflow-hidden rounded-2xl
                               border border-slate-200 bg-white shadow-sm
                               transition hover:-translate-y-0.5 hover:shadow-md"
                    >

                        {{-- Role Header --}}
                        <div class="border-b border-slate-100 p-6">

                            <div class="flex items-start justify-between gap-4">

                                <div class="flex min-w-0 items-center gap-4">

                                    <div
                                        class="flex h-12 w-12 shrink-0
                                               items-center justify-center
                                               rounded-xl bg-indigo-50
                                               text-lg font-bold text-indigo-700"
                                    >
                                        {{ strtoupper(substr($role->name, 0, 1)) }}
                                    </div>

                                    <div class="min-w-0">
                                        <h3 class="truncate text-lg font-bold text-slate-900">
                                            {{ $role->name }}
                                        </h3>

                                        <div
                                            class="mt-1 inline-flex rounded-full
                                                   bg-slate-100 px-2.5 py-1
                                                   text-xs font-semibold text-slate-600"
                                        >
                                            {{ $role->slug }}
                                        </div>
                                    </div>

                                </div>

                                <div
                                    class="shrink-0 rounded-full bg-indigo-50
                                           px-3 py-1 text-xs font-semibold
                                           text-indigo-700"
                                >
                                    {{ $role->permissions->count() }}
                                    Permissions
                                </div>

                            </div>

                            @if($role->description)
                                <p class="mt-4 text-sm leading-6 text-slate-500">
                                    {{ $role->description }}
                                </p>
                            @endif

                        </div>


                        {{-- Permissions --}}
                        <div class="flex-1 p-6">

                            <div class="mb-4 flex items-center justify-between">

                                <div
                                    class="text-xs font-semibold uppercase
                                           tracking-wider text-slate-400"
                                >
                                    Assigned Permissions
                                </div>

                                <div class="text-xs font-medium text-slate-400">
                                    {{ $role->permissions->count() }} assigned
                                </div>

                            </div>

                            @if($role->permissions->isNotEmpty())

                                <div class="max-h-80 space-y-2 overflow-y-auto pr-1">

                                    @foreach($role->permissions->sortBy('name') as $permission)

                                        <div
                                            class="flex items-start gap-3 rounded-xl
                                                   border border-slate-100 bg-slate-50
                                                   px-3 py-3"
                                        >
                                            <div
                                                class="mt-0.5 flex h-5 w-5 shrink-0
                                                       items-center justify-center
                                                       rounded-full bg-emerald-100
                                                       text-xs font-bold text-emerald-700"
                                            >
                                                ✓
                                            </div>

                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-slate-700">
                                                    {{ $permission->name }}
                                                </div>

                                                <div class="mt-0.5 break-all text-xs text-slate-400">
                                                    {{ $permission->slug }}
                                                </div>
                                            </div>
                                        </div>

                                    @endforeach

                                </div>

                            @else

                                <div
                                    class="rounded-xl border border-dashed
                                           border-slate-200 p-8 text-center"
                                >
                                    <div
                                        class="mx-auto mb-3 flex h-10 w-10
                                               items-center justify-center
                                               rounded-full bg-slate-100
                                               text-slate-400"
                                    >
                                        🔒
                                    </div>

                                    <p class="text-sm font-medium text-slate-600">
                                        No permissions assigned
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        Edit this role to assign permissions.
                                    </p>
                                </div>

                            @endif

                        </div>


                        {{-- ================================================= --}}
                        {{-- Card Footer --}}
                        {{-- ================================================= --}}

                        @if(auth()->user()->hasPermission('roles.manage'))

                            <div
                                class="border-t border-slate-100
                                       bg-slate-50/50 px-6 py-4"
                            >
                                <div class="flex items-center gap-3">

                                    {{-- Edit --}}
                                    <a
                                        href="{{ route('admin.roles.edit', $role) }}"
                                        class="flex flex-1 items-center justify-center gap-2
                                               rounded-xl border border-indigo-200
                                               bg-white px-4 py-2.5
                                               text-sm font-semibold text-indigo-700
                                               transition
                                               hover:border-indigo-300
                                               hover:bg-indigo-50"
                                    >
                                        <span>✎</span>
                                        Edit Permissions
                                    </a>

                                    {{-- Delete --}}
                                    <form
                                        method="POST"
                                        action="{{ route('admin.roles.destroy', $role) }}"
                                        onsubmit="return confirm('Are you sure you want to delete this role?');"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center
                                                   gap-2 rounded-xl border border-red-200
                                                   bg-white px-4 py-2.5
                                                   text-sm font-semibold text-red-600
                                                   transition
                                                   hover:border-red-300
                                                   hover:bg-red-50"
                                        >
                                            <span>🗑</span>
                                            Delete
                                        </button>
                                    </form>

                                </div>
                            </div>

                        @endif

                    </div>

                @empty

                    <div
                        class="col-span-full rounded-2xl border
                               border-dashed border-slate-300
                               bg-white p-12 text-center"
                    >
                        <div
                            class="mx-auto mb-4 flex h-14 w-14
                                   items-center justify-center
                                   rounded-full bg-slate-100 text-2xl"
                        >
                            🔐
                        </div>

                        <h3 class="text-lg font-semibold text-slate-900">
                            No roles found
                        </h3>

                        <p class="mt-2 text-sm text-slate-500">
                            Create your first role and assign its permissions.
                        </p>

                        @if(auth()->user()->hasPermission('roles.manage'))
                            <a
                                href="{{ route('admin.roles.create') }}"
                                class="mt-5 inline-flex items-center justify-center
                                       gap-2 rounded-xl bg-indigo-600
                                       px-5 py-2.5 text-sm font-semibold
                                       text-white transition hover:bg-indigo-700"
                            >
                                <span>+</span>
                                Add Role
                            </a>
                        @endif
                    </div>

                @endforelse

            </div>

        </div>
    </div>

</x-app-layout>