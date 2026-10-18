<x-app-layout>

    <x-slot name="header">
        <div>
            <x-back-link href="{{ route('admin.roles.index') }}" :label="'Roles & Permissions'" />
            <h1 class="mt-2 text-2xl font-bold text-slate-900">
                Add Role
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Create a new system role and assign its permissions.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">

            {{-- ========================================================= --}}
            {{-- Validation Errors --}}
            {{-- ========================================================= --}}

            @if($errors->any())
                <div
                    class="mb-6 rounded-xl border border-red-200
                           bg-red-50 px-5 py-4"
                >
                    <h3 class="text-sm font-semibold text-red-700">
                        Please correct the following errors:
                    </h3>

                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-600">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif


            {{-- ========================================================= --}}
            {{-- Form --}}
            {{-- ========================================================= --}}

            <form
                method="POST"
                action="{{ route('admin.roles.store') }}"
                class="space-y-6"
            >
                @csrf


                {{-- ===================================================== --}}
                {{-- Role Information --}}
                {{-- ===================================================== --}}

                <div
                    class="overflow-hidden rounded-2xl
                           border border-slate-200
                           bg-white shadow-sm"
                >
                    <div class="border-b border-slate-100 px-6 py-5">
                        <h2 class="text-lg font-bold text-slate-900">
                            Role Information
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Enter the basic information for the new role.
                        </p>
                    </div>

                    <div class="space-y-6 p-6">

                        {{-- Role Name --}}
                        <div>
                            <label
                                for="name"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Role Name
                                <span class="text-red-500">*</span>
                            </label>

                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                placeholder="Example: Project Manager"
                                class="mt-2 block w-full rounded-xl
                                       border-slate-300 shadow-sm
                                       focus:border-indigo-500
                                       focus:ring-indigo-500"
                            >

                            <p class="mt-2 text-xs text-slate-400">
                                Enter a unique and descriptive name for this role.
                            </p>
                        </div>


                        {{-- Description --}}
                        <div>
                            <label
                                for="description"
                                class="block text-sm font-semibold text-slate-700"
                            >
                                Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="Describe the responsibilities of this role..."
                                class="mt-2 block w-full rounded-xl
                                       border-slate-300 shadow-sm
                                       focus:border-indigo-500
                                       focus:ring-indigo-500"
                            >{{ old('description') }}</textarea>

                            <p class="mt-2 text-xs text-slate-400">
                                Optional description explaining the purpose of this role.
                            </p>
                        </div>

                    </div>
                </div>


                {{-- ===================================================== --}}
                {{-- Permissions --}}
                {{-- ===================================================== --}}

                <div
                    class="overflow-hidden rounded-2xl
                           border border-slate-200
                           bg-white shadow-sm"
                >

                    <div
                        class="flex flex-col gap-4 border-b border-slate-100
                               px-6 py-5 sm:flex-row
                               sm:items-center sm:justify-between"
                    >
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">
                                Permissions
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Select the actions this role is allowed to perform.
                            </p>
                        </div>

                        @if($permissions->isNotEmpty())
                            <button
                                type="button"
                                id="togglePermissions"
                                class="inline-flex items-center justify-center
                                       rounded-xl border border-indigo-200
                                       bg-white px-4 py-2
                                       text-sm font-semibold text-indigo-700
                                       transition hover:bg-indigo-50"
                            >
                                Select All
                            </button>
                        @endif
                    </div>


                    <div class="p-6">

                        @if($permissions->isNotEmpty())

                            <div class="grid gap-3 md:grid-cols-2">

                                @foreach($permissions as $permission)

                                    <label
                                        class="group flex cursor-pointer
                                               items-start gap-3 rounded-xl
                                               border border-slate-200
                                               p-4 transition
                                               hover:border-indigo-200
                                               hover:bg-indigo-50/40"
                                    >
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->id }}"
                                            @checked(
                                                in_array(
                                                    $permission->id,
                                                    old('permissions', [])
                                                )
                                            )
                                            class="permission-checkbox mt-1
                                                   rounded border-slate-300
                                                   text-indigo-600
                                                   shadow-sm
                                                   focus:ring-indigo-500"
                                        >

                                        <div class="min-w-0">

                                            <div
                                                class="text-sm font-semibold
                                                       text-slate-700
                                                       group-hover:text-indigo-700"
                                            >
                                                {{ $permission->name }}
                                            </div>

                                            <div
                                                class="mt-1 break-all
                                                       text-xs text-slate-400"
                                            >
                                                {{ $permission->slug }}
                                            </div>

                                            @if($permission->description)
                                                <p
                                                    class="mt-2 text-xs
                                                           leading-5 text-slate-500"
                                                >
                                                    {{ $permission->description }}
                                                </p>
                                            @endif

                                        </div>
                                    </label>

                                @endforeach

                            </div>

                        @else

                            <div
                                class="rounded-xl border border-dashed
                                       border-slate-300 p-10 text-center"
                            >
                                <div class="text-2xl">
                                    🔒
                                </div>

                                <h3
                                    class="mt-3 text-sm font-semibold
                                           text-slate-700"
                                >
                                    No permissions available
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Create permissions before assigning them to a role.
                                </p>
                            </div>

                        @endif

                    </div>

                </div>


                {{-- ===================================================== --}}
                {{-- Actions --}}
                {{-- ===================================================== --}}

                <div
                    class="flex flex-col-reverse gap-3
                           sm:flex-row sm:items-center sm:justify-end"
                >

                    <a
                        href="{{ route('admin.roles.index') }}"
                        class="inline-flex items-center justify-center
                               rounded-xl border border-slate-300
                               bg-white px-5 py-2.5
                               text-sm font-semibold text-slate-700
                               transition hover:bg-slate-50"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center
                               gap-2 rounded-xl bg-indigo-600
                               px-5 py-2.5
                               text-sm font-semibold text-white
                               transition hover:bg-indigo-700
                               focus:outline-none focus:ring-2
                               focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        <span>+</span>
                        Create Role
                    </button>

                </div>

            </form>

        </div>
    </div>


    {{-- ============================================================= --}}
    {{-- Select All / Clear All --}}
    {{-- ============================================================= --}}

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButton =
                document.getElementById('togglePermissions');

            const checkboxes =
                Array.from(
                    document.querySelectorAll('.permission-checkbox')
                );

            if (!toggleButton || checkboxes.length === 0) {
                return;
            }

            function allSelected() {
                return checkboxes.every(
                    checkbox => checkbox.checked
                );
            }

            function updateButtonText() {
                toggleButton.textContent =
                    allSelected() ? 'Clear All' : 'Select All';
            }

            toggleButton.addEventListener('click', function () {
                const shouldSelect = !allSelected();

                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = shouldSelect;
                });

                updateButtonText();
            });

            checkboxes.forEach(function (checkbox) {
                checkbox.addEventListener(
                    'change',
                    updateButtonText
                );
            });

            updateButtonText();
        });
    </script>

</x-app-layout>