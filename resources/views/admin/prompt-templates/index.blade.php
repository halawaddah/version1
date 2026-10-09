<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">

            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Prompt Templates
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Manage predefined AI prompts and track their versions.
                </p>
            </div>

            <a
                href="{{ route('admin.prompt-templates.create') }}"
                class="
                    inline-flex items-center rounded-lg
                    bg-indigo-600 px-4 py-2
                    text-sm font-semibold text-white
                    shadow-sm transition
                    hover:bg-indigo-700
                "
            >
                + Add Prompt Template
            </a>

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
                        bg-green-50 px-5 py-4
                        shadow-sm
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
            {{-- Information Card                                      --}}
            {{-- ===================================================== --}}

            <div
                class="
                    mb-6 rounded-xl border border-gray-200
                    bg-white p-5 shadow-sm
                "
            >
                <div class="flex items-start gap-4">

                    <div
                        class="
                            flex h-11 w-11 shrink-0
                            items-center justify-center
                            rounded-xl bg-indigo-100
                            font-bold text-indigo-700
                        "
                    >
                        P
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-900">
                            Prompt Management & Engineering
                        </h3>

                        <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-600">
                            Prompt templates provide a consistent structure for AI
                            risk analysis. Every prompt update is stored as a new
                            version so previous assessment configurations can be
                            traced without overwriting historical prompt content.
                        </p>
                    </div>

                </div>
            </div>


            {{-- ===================================================== --}}
            {{-- Prompt Templates                                      --}}
            {{-- ===================================================== --}}

            <div
                class="
                    overflow-hidden rounded-xl
                    border border-gray-200
                    bg-white shadow-sm
                "
            >

                <div
                    class="
                        flex items-center justify-between
                        border-b border-gray-200
                        px-6 py-4
                    "
                >
                    <div>
                        <h3 class="font-semibold text-gray-900">
                            Available Templates
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ $templates->count() }}
                            {{ $templates->count() === 1 ? 'template' : 'templates' }}
                        </p>
                    </div>
                </div>


                @if ($templates->isEmpty())

                    {{-- Empty State --}}
                    <div class="px-6 py-16 text-center">

                        <div
                            class="
                                mx-auto flex h-14 w-14
                                items-center justify-center
                                rounded-full bg-gray-100
                                text-xl font-bold text-gray-500
                            "
                        >
                            P
                        </div>

                        <h3 class="mt-4 text-base font-semibold text-gray-900">
                            No Prompt Templates Found
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                            Create the first predefined prompt template that will
                            be used to analyze User Stories.
                        </p>

                        <a
                            href="{{ route('admin.prompt-templates.create') }}"
                            class="
                                mt-5 inline-flex items-center
                                rounded-lg bg-indigo-600
                                px-4 py-2 text-sm
                                font-semibold text-white
                                transition hover:bg-indigo-700
                            "
                        >
                            Add First Prompt Template
                        </a>

                    </div>

                @else

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">

                                <tr>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Template
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Latest Version
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Status
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Updated
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-right
                                            text-xs font-semibold uppercase
                                            tracking-wider text-gray-500
                                        "
                                    >
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody class="divide-y divide-gray-100 bg-white">

                                @foreach ($templates as $template)

                                    <tr class="transition hover:bg-gray-50">

                                        {{-- Template --}}
                                        <td class="px-6 py-4">

                                            <a
                                                href="{{ route(
                                                    'admin.prompt-templates.show',
                                                    $template
                                                ) }}"
                                                class="
                                                    inline-flex items-center gap-2
                                                    font-semibold text-gray-900
                                                    transition
                                                    hover:text-indigo-600
                                                "
                                            >
                                                <span>
                                                    {{ $template->name }}
                                                </span>

                                                <span
                                                    class="
                                                        text-xs text-gray-400
                                                        transition
                                                        group-hover:text-indigo-500
                                                    "
                                                >
                                                    ›
                                                </span>
                                            </a>

                                            <div class="mt-1 text-xs text-gray-500">
                                                {{ $template->slug }}
                                            </div>

                                            @if ($template->description)
                                                <div
                                                    class="
                                                        mt-2 max-w-md
                                                        text-sm text-gray-500
                                                    "
                                                >
                                                    {{ \Illuminate\Support\Str::limit(
                                                        $template->description,
                                                        100
                                                    ) }}
                                                </div>
                                            @endif

                                        </td>


                                        {{-- Latest Version --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            @if ($template->latestVersion)

                                                <span
                                                    class="
                                                        inline-flex items-center
                                                        rounded-full
                                                        bg-indigo-50 px-3 py-1
                                                        text-xs font-semibold
                                                        text-indigo-700
                                                    "
                                                >
                                                    Version
                                                    {{ $template->latestVersion->version }}
                                                </span>

                                            @else

                                                <span
                                                    class="
                                                        inline-flex rounded-full
                                                        bg-gray-100 px-3 py-1
                                                        text-xs font-semibold
                                                        text-gray-500
                                                    "
                                                >
                                                    No Version
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Status --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            @if ($template->is_active)

                                                <span
                                                    class="
                                                        inline-flex items-center
                                                        gap-2 rounded-full
                                                        bg-green-100 px-3 py-1
                                                        text-xs font-semibold
                                                        text-green-700
                                                    "
                                                >
                                                    <span
                                                        class="
                                                            h-2 w-2
                                                            rounded-full
                                                            bg-green-500
                                                        "
                                                    ></span>

                                                    Active
                                                </span>

                                            @else

                                                <span
                                                    class="
                                                        inline-flex items-center
                                                        gap-2 rounded-full
                                                        bg-gray-100 px-3 py-1
                                                        text-xs font-semibold
                                                        text-gray-600
                                                    "
                                                >
                                                    <span
                                                        class="
                                                            h-2 w-2
                                                            rounded-full
                                                            bg-gray-400
                                                        "
                                                    ></span>

                                                    Inactive
                                                </span>

                                            @endif

                                        </td>


                                        {{-- Updated --}}
                                        <td
                                            class="
                                                whitespace-nowrap px-6 py-4
                                                text-sm text-gray-500
                                            "
                                        >
                                            {{ $template->updated_at->diffForHumans() }}
                                        </td>


                                        {{-- Actions --}}
                                        <td class="whitespace-nowrap px-6 py-4 text-right">

                                            <div
                                                class="
                                                    flex items-center
                                                    justify-end gap-2
                                                "
                                            >

                                                {{-- Edit Metadata --}}
                                                <a
                                                    href="{{ route(
                                                        'admin.prompt-templates.edit',
                                                        $template
                                                    ) }}"
                                                    class="
                                                        rounded-lg
                                                        border border-gray-300
                                                        px-3 py-2
                                                        text-xs font-semibold
                                                        text-gray-700
                                                        transition
                                                        hover:bg-gray-50
                                                    "
                                                >
                                                    Edit
                                                </a>


                                                {{-- Activate / Deactivate --}}
                                                @if ($template->is_active)

                                                    <form
                                                        method="POST"
                                                        action="{{ route(
                                                            'admin.prompt-templates.deactivate',
                                                            $template
                                                        ) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <button
                                                            type="submit"
                                                            class="
                                                                rounded-lg
                                                                border border-yellow-300
                                                                bg-yellow-50
                                                                px-3 py-2
                                                                text-xs font-semibold
                                                                text-yellow-700
                                                                transition
                                                                hover:bg-yellow-100
                                                            "
                                                        >
                                                            Deactivate
                                                        </button>
                                                    </form>

                                                @else

                                                    <form
                                                        method="POST"
                                                        action="{{ route(
                                                            'admin.prompt-templates.activate',
                                                            $template
                                                        ) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <button
                                                            type="submit"
                                                            class="
                                                                rounded-lg
                                                                border border-green-300
                                                                bg-green-50
                                                                px-3 py-2
                                                                text-xs font-semibold
                                                                text-green-700
                                                                transition
                                                                hover:bg-green-100
                                                            "
                                                        >
                                                            Activate
                                                        </button>
                                                    </form>

                                                @endif


                                                {{-- Delete --}}
                                                <form
                                                    method="POST"
                                                    action="{{ route(
                                                        'admin.prompt-templates.destroy',
                                                        $template
                                                    ) }}"
                                                    onsubmit="return confirm(
                                                        'Are you sure you want to delete this prompt template and all of its versions?'
                                                    );"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="
                                                            rounded-lg
                                                            border border-red-200
                                                            bg-red-50
                                                            px-3 py-2
                                                            text-xs font-semibold
                                                            text-red-700
                                                            transition
                                                            hover:bg-red-100
                                                        "
                                                    >
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

            </div>

        </div>

    </div>
</x-app-layout>