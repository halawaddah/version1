<x-app-layout>

    <x-slot name="header">
        <div>
            <a
                href="{{ route('admin.roles.index') }}"
                class="text-sm font-semibold text-indigo-600 transition hover:text-indigo-700"
            >
                ← Roles & Permissions
            </a>

            <h1 class="mt-2 text-2xl font-bold text-slate-900">
                Edit Permissions
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Configure the permissions assigned to the
                <span class="font-semibold text-slate-700">
                    {{ $role->name }}
                </span>
                role.
            </p>
        </div>
    </x-slot>


    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">


            {{-- ========================================================= --}}
            {{-- Validation Errors                                         --}}
            {{-- ========================================================= --}}

            @if ($errors->any())

                <div
                    class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4"
                >

                    <h3 class="text-sm font-semibold text-red-800">
                        Please correct the following errors:
                    </h3>

                    <ul class="mt-2 list-inside list-disc text-sm text-red-700">

                        @foreach ($errors->all() as $error)

                            <li>
                                {{ $error }}
                            </li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- ========================================================= --}}
            {{-- Role Information                                          --}}
            {{-- ========================================================= --}}

            <div
                class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
            >

                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >

                    <div class="flex items-center gap-4">

                        {{-- Role Icon --}}
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-xl font-bold text-indigo-700"
                        >
                            {{ strtoupper(substr($role->name, 0, 1)) }}
                        </div>


                        {{-- Role Details --}}
                        <div>

                            <h2 class="text-lg font-bold text-slate-900">
                                {{ $role->name }}
                            </h2>

                            <div class="mt-1 flex flex-wrap items-center gap-2">

                                <span
                                    class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"
                                >
                                    {{ $role->slug }}
                                </span>

                                <span
                                    class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700"
                                >
                                    {{ $role->permissions->count() }}
                                    currently assigned
                                </span>

                            </div>

                        </div>

                    </div>

                </div>


                @if($role->description)

                    <p class="mt-5 border-t border-slate-100 pt-5 text-sm leading-6 text-slate-500">
                        {{ $role->description }}
                    </p>

                @endif

            </div>


            {{-- ========================================================= --}}
            {{-- Permissions Form                                          --}}
            {{-- ========================================================= --}}

            <form
                method="POST"
                action="{{ route('admin.roles.update', $role) }}"
                x-data="{
                    selectAll: false,

                    toggleAll() {
                        document
                            .querySelectorAll('.permission-checkbox')
                            .forEach(checkbox => {
                                checkbox.checked = this.selectAll;
                            });
                    }
                }"
            >

                @csrf
                @method('PUT')


                <div
                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                >


                    {{-- Permissions Header --}}
                    <div
                        class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between"
                    >

                        <div>

                            <h2 class="font-bold text-slate-900">
                                Available Permissions
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Select the actions this role is allowed to perform.
                            </p>

                        </div>


                        {{-- Select All --}}
                        <label
                            class="inline-flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5"
                        >

                            <input
                                type="checkbox"
                                x-model="selectAll"
                                @change="toggleAll()"
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >

                            <span class="text-sm font-semibold text-slate-700">
                                Select All
                            </span>

                        </label>

                    </div>


                    {{-- Permissions --}}
                    <div class="p-6">

                        @php
                            $groupedPermissions = $permissions->groupBy(
                                fn ($permission) => \Illuminate\Support\Str::before(
                                    $permission->slug,
                                    '.'
                                )
                            );

                            $selectedPermissions = old(
                                'permissions',
                                $role->permissions->pluck('id')->all()
                            );
                        @endphp


                        <div class="space-y-8">

                            @foreach($groupedPermissions as $group => $groupPermissions)

                                <section>

                                    {{-- Group Title --}}
                                    <div class="mb-4 flex items-center gap-3">

                                        <div
                                            class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold uppercase text-slate-600"
                                        >
                                            {{ strtoupper(substr($group, 0, 1)) }}
                                        </div>

                                        <div>

                                            <h3
                                                class="text-sm font-bold capitalize text-slate-900"
                                            >
                                                {{ str_replace('-', ' ', $group) }}
                                            </h3>

                                            <p class="text-xs text-slate-400">
                                                {{ $groupPermissions->count() }}
                                                permissions
                                            </p>

                                        </div>

                                    </div>


                                    {{-- Permission Cards --}}
                                    <div
                                        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                                    >

                                        @foreach($groupPermissions as $permission)

                                            <label
                                                class="group relative flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/40"
                                            >

                                                <input
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $permission->id }}"
                                                    class="permission-checkbox mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                    @checked(
                                                        in_array(
                                                            $permission->id,
                                                            $selectedPermissions
                                                        )
                                                    )
                                                >


                                                <div class="min-w-0">

                                                    <div
                                                        class="text-sm font-semibold text-slate-800"
                                                    >
                                                        {{ $permission->name }}
                                                    </div>

                                                    <div
                                                        class="mt-1 break-all text-xs font-medium text-indigo-500"
                                                    >
                                                        {{ $permission->slug }}
                                                    </div>


                                                    @if($permission->description)

                                                        <p
                                                            class="mt-2 text-xs leading-5 text-slate-500"
                                                        >
                                                            {{ $permission->description }}
                                                        </p>

                                                    @endif

                                                </div>

                                            </label>

                                        @endforeach

                                    </div>

                                </section>

                            @endforeach

                        </div>

                    </div>


                    {{-- ================================================= --}}
                    {{-- Actions                                            --}}
                    {{-- ================================================= --}}

                    <div
                        class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between"
                    >

                        <p class="text-xs text-slate-500">
                            Changes take effect immediately after saving.
                        </p>


                        <div class="flex items-center justify-end gap-3">

                            <a
                                href="{{ route('admin.roles.index') }}"
                                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                            >
                                Cancel
                            </a>

                            <button
                                type="submit"
                                class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                            >
                                Save Changes
                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>
    </div>

</x-app-layout>