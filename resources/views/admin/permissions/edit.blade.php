<x-app-layout>

    <x-slot name="header">
        <div>
            <a
                href="{{ route('admin.permissions.index') }}"
                class="text-sm font-semibold text-indigo-600 hover:text-indigo-700"
            >
                ← Permissions
            </a>

            <h1 class="mt-2 text-2xl font-bold text-slate-900">
                Edit Permission
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Update permission information in the RBAC system.
            </p>
        </div>
    </x-slot>


    <div class="py-8">

        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">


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
            {{-- Permission Information                                    --}}
            {{-- ========================================================= --}}

            <div
                class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >

                <div class="flex items-center gap-4">

                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg font-bold text-indigo-700"
                    >
                        ✓
                    </div>

                    <div>

                        <div class="text-sm text-slate-500">
                            Editing permission
                        </div>

                        <div class="mt-1 font-bold text-slate-900">
                            {{ $permission->name }}
                        </div>

                        <div class="mt-1 text-xs font-medium text-slate-400">
                            {{ $permission->slug }}
                        </div>

                    </div>

                </div>

            </div>


            {{-- ========================================================= --}}
            {{-- Edit Form                                                 --}}
            {{-- ========================================================= --}}

            <form
                method="POST"
                action="{{ route('admin.permissions.update', $permission) }}"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
            >

                @csrf
                @method('PUT')


                <div class="space-y-6">


                    {{-- Permission Name --}}
                    <div>

                        <label
                            for="name"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Permission Name
                        </label>

                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $permission->name) }}"
                            required
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        @error('name')

                            <p class="mt-2 text-sm text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Permission Slug --}}
                    <div>

                        <label
                            for="slug"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Permission Slug
                        </label>

                        <input
                            id="slug"
                            name="slug"
                            type="text"
                            value="{{ old('slug', $permission->slug) }}"
                            required
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        <p class="mt-2 text-xs text-slate-500">
                            Use lowercase letters, numbers, dots, and hyphens only.
                        </p>

                        @error('slug')

                            <p class="mt-2 text-sm text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- Description --}}
                    <div>

                        <label
                            for="description"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"
                        >{{ old('description', $permission->description) }}</textarea>

                        @error('description')

                            <p class="mt-2 text-sm text-red-600">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>

                </div>


                {{-- ===================================================== --}}
                {{-- Actions                                               --}}
                {{-- ===================================================== --}}

                <div
                    class="mt-8 flex items-center justify-end gap-3 border-t border-slate-100 pt-6"
                >

                    <a
                        href="{{ route('admin.permissions.index') }}"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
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

            </form>

        </div>

    </div>

</x-app-layout>