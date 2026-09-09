<x-app-layout>

    <x-slot name="header">
        <div>
            <a
                href="{{ route('admin.roles.index') }}"
                class="text-sm font-semibold text-indigo-600 hover:text-indigo-700"
            >
                ← Roles & Permissions
            </a>

            <h1 class="mt-2 text-2xl font-bold text-slate-900">
                Permission Management
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                View and manage permissions available in the RBAC system.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- Messages --}}
            @if(session('success'))
                <div
                    class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700"
                >
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div
                    class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-700"
                >
                    {{ session('error') }}
                </div>
            @endif

            {{-- Page Header --}}
            <div
                class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="text-xl font-bold text-slate-900">
                        System Permissions
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        {{ $permissions->total() }} permissions registered.
                    </p>
                </div>

                <a
                    href="{{ route('admin.permissions.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    <span class="text-lg leading-none">+</span>
                    Add Permission
                </a>
            </div>

            {{-- Permissions Table --}}
            <div
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-slate-200">

                        <thead class="bg-slate-50">
                            <tr>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"
                                >
                                    Permission
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"
                                >
                                    Slug
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"
                                >
                                    Description
                                </th>

                                <th
                                    class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-slate-500"
                                >
                                    Roles
                                </th>

                                <th
                                    class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500"
                                >
                                    Actions
                                </th>

                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @forelse($permissions as $permission)

                                <tr class="transition hover:bg-slate-50">

                                    {{-- Permission --}}
                                    <td class="px-6 py-4">

                                        <div class="flex items-center gap-3">

                                            <div
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-sm font-bold text-indigo-700"
                                            >
                                                ✓
                                            </div>

                                            <span class="font-semibold text-slate-900">
                                                {{ $permission->name }}
                                            </span>

                                        </div>

                                    </td>

                                    {{-- Slug --}}
                                    <td class="px-6 py-4">

                                        <span
                                            class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"
                                        >
                                            {{ $permission->slug }}
                                        </span>

                                    </td>

                                    {{-- Description --}}
                                    <td
                                        class="max-w-md px-6 py-4 text-sm text-slate-500"
                                    >
                                        {{ $permission->description ?? 'No description' }}
                                    </td>

                                    {{-- Roles --}}
                                    <td class="px-6 py-4 text-center">

                                        <span
                                            class="inline-flex rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700"
                                        >
                                            {{ $permission->roles_count }}
                                        </span>

                                    </td>

                                    {{-- Actions --}}
                                    <td class="whitespace-nowrap px-6 py-4 text-right">

                                        <div
                                            class="flex items-center justify-end gap-2"
                                        >

                                            {{-- Edit --}}
                                            <a
                                                href="{{ route('admin.permissions.edit', $permission) }}"
                                                class="inline-flex items-center justify-center rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                                            >
                                                Edit
                                            </a>

                                            {{-- Delete --}}
                                            <form
                                                method="POST"
                                                action="{{ route('admin.permissions.destroy', $permission) }}"
                                                onsubmit="return confirm('Are you sure you want to delete this permission? This action cannot be undone.');"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                                                >
                                                    Delete
                                                </button>
                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td
                                        colspan="5"
                                        class="px-6 py-14 text-center"
                                    >

                                        <div
                                            class="mx-auto flex max-w-sm flex-col items-center"
                                        >

                                            <div
                                                class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl"
                                            >
                                                🔐
                                            </div>

                                            <h3 class="font-semibold text-slate-900">
                                                No permissions found
                                            </h3>

                                            <p class="mt-1 text-sm text-slate-500">
                                                Create your first permission to get started.
                                            </p>

                                            <a
                                                href="{{ route('admin.permissions.create') }}"
                                                class="mt-5 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                                            >
                                                + Add Permission
                                            </a>

                                        </div>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>
            </div>

            {{-- Pagination --}}
            @if($permissions->hasPages())
                <div class="mt-6">
                    {{ $permissions->links() }}
                </div>
            @endif

        </div>
    </div>

</x-app-layout>