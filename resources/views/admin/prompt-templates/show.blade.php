<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">

            <div>
                <div class="flex items-center gap-3">

                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        {{ $template->name }}
                    </h2>

                    @if ($template->is_active)
                        <span
                            class="
                                inline-flex items-center gap-2
                                rounded-full bg-green-100
                                px-3 py-1
                                text-xs font-semibold text-green-700
                            "
                        >
                            <span class="h-2 w-2 rounded-full bg-green-500"></span>
                            Active
                        </span>
                    @else
                        <span
                            class="
                                inline-flex items-center gap-2
                                rounded-full bg-gray-100
                                px-3 py-1
                                text-xs font-semibold text-gray-600
                            "
                        >
                            <span class="h-2 w-2 rounded-full bg-gray-400"></span>
                            Inactive
                        </span>
                    @endif

                </div>

                <p class="mt-1 text-sm text-gray-500">
                    Prompt details, version history, and controlled version management.
                </p>
            </div>

            <div class="flex items-center gap-2">

                <a
                    href="{{ route('admin.prompt-templates.edit', $template) }}"
                    class="
                        inline-flex items-center rounded-lg
                        border border-gray-300 bg-white
                        px-4 py-2 text-sm font-semibold text-gray-700
                        shadow-sm transition hover:bg-gray-50
                    "
                >
                    Edit Template
                </a>

                <a
                    href="{{ route('admin.prompt-templates.index') }}"
                    class="
                        inline-flex items-center rounded-lg
                        border border-gray-300 bg-white
                        px-4 py-2 text-sm font-semibold text-gray-700
                        shadow-sm transition hover:bg-gray-50
                    "
                >
                    Back
                </a>

            </div>
        </div>
    </x-slot>


    <div class="py-8">

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            {{-- ===================================================== --}}
            {{-- Success Message                                       --}}
            {{-- ===================================================== --}}

            @if (session('success'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="
                        mb-6 flex items-start justify-between gap-4
                        rounded-xl border border-green-200
                        bg-green-50 px-5 py-4 shadow-sm
                    "
                    role="alert"
                >
                    <div class="flex items-start gap-3">

                        <div
                            class="
                                flex h-10 w-10 shrink-0
                                items-center justify-center
                                rounded-full bg-green-100
                                font-bold text-green-700
                            "
                        >
                            ✓
                        </div>

                        <div>
                            <h3 class="text-sm font-semibold text-green-900">
                                Operation Completed Successfully
                            </h3>

                            <p class="mt-1 text-sm text-green-700">
                                {{ session('success') }}
                            </p>
                        </div>

                    </div>

                    <button
                        type="button"
                        @click="show = false"
                        class="
                            flex h-8 w-8 items-center justify-center
                            rounded-lg text-green-600
                            transition
                            hover:bg-green-100 hover:text-green-900
                        "
                        aria-label="Close message"
                    >
                        ✕
                    </button>
                </div>
            @endif


            {{-- ===================================================== --}}
            {{-- Validation Errors                                     --}}
            {{-- ===================================================== --}}

            @if ($errors->any())
                <div
                    class="
                        mb-6 rounded-xl border border-red-200
                        bg-red-50 p-4
                    "
                >
                    <h3 class="text-sm font-semibold text-red-800">
                        Please correct the following errors:
                    </h3>

                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif


            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

                {{-- ================================================= --}}
                {{-- Main Content                                      --}}
                {{-- ================================================= --}}

                <div class="space-y-6 xl:col-span-2">


                    {{-- ============================================= --}}
                    {{-- Template Information                          --}}
                    {{-- ============================================= --}}

                    <div
                        class="
                            overflow-hidden rounded-xl
                            border border-gray-200
                            bg-white shadow-sm
                        "
                    >

                        <div class="border-b border-gray-200 px-6 py-5">

                            <h3 class="font-semibold text-gray-900">
                                Template Information
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                General information about this predefined prompt.
                            </p>

                        </div>


                        <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">

                            <div>
                                <div
                                    class="
                                        text-xs font-semibold uppercase
                                        tracking-wider text-gray-500
                                    "
                                >
                                    Template Name
                                </div>

                                <div class="mt-2 text-sm font-semibold text-gray-900">
                                    {{ $template->name }}
                                </div>
                            </div>


                            <div>
                                <div
                                    class="
                                        text-xs font-semibold uppercase
                                        tracking-wider text-gray-500
                                    "
                                >
                                    Slug
                                </div>

                                <div class="mt-2 font-mono text-sm text-gray-700">
                                    {{ $template->slug }}
                                </div>
                            </div>


                            <div class="sm:col-span-2">

                                <div
                                    class="
                                        text-xs font-semibold uppercase
                                        tracking-wider text-gray-500
                                    "
                                >
                                    Description
                                </div>

                                <div class="mt-2 text-sm leading-6 text-gray-700">
                                    {{ $template->description ?: 'No description provided.' }}
                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- ============================================= --}}
                    {{-- Latest Prompt Content                          --}}
                    {{-- ============================================= --}}

                    <div
                        class="
                            overflow-hidden rounded-xl
                            border border-gray-200
                            bg-white shadow-sm
                        "
                    >

                        <div
                            class="
                                flex items-center justify-between gap-4
                                border-b border-gray-200
                                px-6 py-5
                            "
                        >

                            <div>
                                <h3 class="font-semibold text-gray-900">
                                    Current Prompt Content
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    The latest version currently available for AI analysis.
                                </p>
                            </div>


                            @if ($template->versions->isNotEmpty())

                                <span
                                    class="
                                        rounded-full bg-indigo-50
                                        px-3 py-1 text-xs
                                        font-semibold text-indigo-700
                                    "
                                >
                                    Version {{ $template->versions->first()->version }}
                                </span>

                            @endif

                        </div>


                        <div class="p-6">

                            @if ($template->versions->isNotEmpty())

                                <div
                                    class="
                                        max-h-[550px] overflow-y-auto
                                        whitespace-pre-wrap
                                        rounded-xl border border-gray-200
                                        bg-gray-50 p-5
                                        font-mono text-sm leading-6
                                        text-gray-700
                                    "
                                >{{ $template->versions->first()->content }}</div>

                            @else

                                <div
                                    class="
                                        rounded-xl border border-yellow-200
                                        bg-yellow-50 p-4
                                        text-sm text-yellow-800
                                    "
                                >
                                    No prompt versions are currently available.
                                </div>

                            @endif

                        </div>

                    </div>


                    {{-- ============================================= --}}
                    {{-- Create New Version                             --}}
                    {{-- ============================================= --}}

                    <div
                        class="
                            overflow-hidden rounded-xl
                            border border-gray-200
                            bg-white shadow-sm
                        "
                    >

                        <div class="border-b border-gray-200 px-6 py-5">

                            <h3 class="font-semibold text-gray-900">
                                Create New Version
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Update the prompt without overwriting previous versions.
                            </p>

                        </div>


                        <form
                            method="POST"
                            action="{{ route(
                                'admin.prompt-templates.versions.store',
                                $template
                            ) }}"
                            class="space-y-5 p-6"
                        >
                            @csrf


                            <div
                                class="
                                    rounded-xl border border-blue-200
                                    bg-blue-50 p-4
                                "
                            >

                                <div class="text-sm font-semibold text-blue-900">
                                    Version Control
                                </div>

                                <p class="mt-1 text-sm leading-6 text-blue-800">

                                    @if ($template->versions->isNotEmpty())

                                        Saving this content will create
                                        <strong>
                                            Version
                                            {{ $template->versions->first()->version + 1 }}
                                        </strong>.

                                    @else

                                        Saving this content will create
                                        <strong>Version 1</strong>.

                                    @endif

                                    Existing versions will remain unchanged.

                                </p>

                            </div>


                            <div>

                                <label
                                    for="content"
                                    class="block text-sm font-semibold text-gray-700"
                                >
                                    New Prompt Content
                                    <span class="text-red-500">*</span>
                                </label>

                                <textarea
                                    id="content"
                                    name="content"
                                    rows="20"
                                    required
                                    spellcheck="false"
                                    class="
                                        mt-2 block w-full rounded-lg
                                        border-gray-300
                                        font-mono text-sm leading-6
                                        shadow-sm
                                        focus:border-indigo-500
                                        focus:ring-indigo-500
                                    "
                                >{{ old(
                                    'content',
                                    $template->versions->isNotEmpty()
                                        ? $template->versions->first()->content
                                        : ''
                                ) }}</textarea>

                                <p class="mt-2 text-xs text-gray-500">
                                    The latest prompt is copied here so you can modify it
                                    and save the changes as a new version.
                                </p>

                            </div>


                            <div class="flex justify-end">

                                <button
                                    type="submit"
                                    onclick="return confirm(
                                        'Create a new version of this prompt template?'
                                    );"
                                    class="
                                        rounded-lg bg-indigo-600
                                        px-5 py-2.5
                                        text-sm font-semibold text-white
                                        shadow-sm transition
                                        hover:bg-indigo-700
                                    "
                                >
                                    Create New Version
                                </button>

                            </div>

                        </form>

                    </div>

                </div>


                {{-- ================================================= --}}
                {{-- Version History                                    --}}
                {{-- ================================================= --}}

                <div class="xl:col-span-1">

                    <div
                        class="
                            overflow-hidden rounded-xl
                            border border-gray-200
                            bg-white shadow-sm
                        "
                    >

                        <div class="border-b border-gray-200 px-5 py-5">

                            <h3 class="font-semibold text-gray-900">
                                Version History
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $template->versions->count() }}
                                {{ $template->versions->count() === 1
                                    ? 'version'
                                    : 'versions'
                                }}
                            </p>

                        </div>


                        <div class="divide-y divide-gray-100">

                            @forelse ($template->versions as $version)

                                <div class="p-5">

                                    <div class="flex items-start justify-between gap-3">

                                        <div>

                                            <span
                                                class="
                                                    inline-flex rounded-full
                                                    bg-indigo-50 px-3 py-1
                                                    text-xs font-semibold
                                                    text-indigo-700
                                                "
                                            >
                                                Version {{ $version->version }}
                                            </span>

                                            @if ($loop->first)
                                                <span
                                                    class="
                                                        ml-1 inline-flex rounded-full
                                                        bg-green-50 px-2 py-1
                                                        text-[10px] font-semibold
                                                        text-green-700
                                                    "
                                                >
                                                    Latest
                                                </span>
                                            @endif

                                        </div>

                                    </div>


                                    <div class="mt-4 space-y-2 text-xs text-gray-500">

                                        <div>
                                            <span class="font-semibold text-gray-700">
                                                Created:
                                            </span>

                                            {{ $version->created_at->format('M d, Y H:i') }}
                                        </div>


                                        <div>
                                            <span class="font-semibold text-gray-700">
                                                Created By:
                                            </span>

                                            {{ $version->creator?->name ?? 'System' }}
                                        </div>

                                    </div>


                                    <details class="mt-4">

                                        <summary
                                            class="
                                                cursor-pointer text-xs
                                                font-semibold text-indigo-600
                                                transition hover:text-indigo-800
                                            "
                                        >
                                            Show Prompt Content
                                        </summary>

                                        <div
                                            class="
                                                mt-3 max-h-64 overflow-y-auto
                                                whitespace-pre-wrap
                                                rounded-lg bg-gray-50
                                                p-3 font-mono
                                                text-xs leading-5
                                                text-gray-600
                                            "
                                        >{{ $version->content }}</div>

                                    </details>

                                </div>

                            @empty

                                <div class="p-8 text-center">

                                    <div class="text-sm font-medium text-gray-700">
                                        No Version History
                                    </div>

                                    <p class="mt-1 text-xs text-gray-500">
                                        No prompt versions have been created yet.
                                    </p>

                                </div>

                            @endforelse

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</x-app-layout>
