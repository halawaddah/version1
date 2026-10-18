<x-app-layout>
    <x-slot name="header">
        <div>
            <x-back-link href="{{ route('admin.prompt-templates.index') }}" label="Prompt Templates" />
            <h2 class="mt-2 text-xl font-semibold leading-tight text-gray-800">
                Edit Prompt Template
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Update the prompt template information and availability.
            </p>
        </div>
    </x-slot>

    <div class="py-8">

        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">

            {{-- Validation Errors --}}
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


            <form
                method="POST"
                action="{{ route('admin.prompt-templates.update', $template) }}"
                class="space-y-6"
            >
                @csrf
                @method('PUT')


                {{-- Template Information --}}
                <div
                    class="
                        overflow-hidden rounded-xl
                        border border-gray-200 bg-white
                        shadow-sm
                    "
                >

                    <div class="border-b border-gray-200 px-6 py-5">

                        <h3 class="font-semibold text-gray-900">
                            Template Information
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Update the template name, description, and status.
                        </p>

                    </div>


                    <div class="space-y-6 p-6">

                        {{-- Template Name --}}
                        <div>

                            <label
                                for="name"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Template Name
                                <span class="text-red-500">*</span>
                            </label>

                            <input
                                id="name"
                                name="name"
                                type="text"
                                required
                                value="{{ old('name', $template->name) }}"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >

                        </div>


                        {{-- Slug --}}
                        <div>

                            <label
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Slug
                            </label>

                            <input
                                type="text"
                                value="{{ $template->slug }}"
                                disabled
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-200 bg-gray-100
                                    text-gray-500 shadow-sm
                                "
                            >

                            <p class="mt-2 text-xs text-gray-500">
                                The slug is a permanent internal identifier and
                                cannot be changed from this page.
                            </p>

                        </div>


                        {{-- Description --}}
                        <div>

                            <label
                                for="description"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >{{ old('description', $template->description) }}</textarea>

                        </div>

                    </div>

                </div>


                {{-- Current Prompt Version --}}
                <div
                    class="
                        overflow-hidden rounded-xl
                        border border-gray-200 bg-white
                        shadow-sm
                    "
                >

                    <div class="border-b border-gray-200 px-6 py-5">

                        <div class="flex items-center justify-between gap-4">

                            <div>
                                <h3 class="font-semibold text-gray-900">
                                    Current Prompt Version
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    Prompt content is version controlled and is not
                                    overwritten from this page.
                                </p>
                            </div>

                            @if ($template->latestVersion)
                                <span
                                    class="
                                        rounded-full bg-indigo-50
                                        px-3 py-1 text-xs font-semibold
                                        text-indigo-700
                                    "
                                >
                                    Version {{ $template->latestVersion->version }}
                                </span>
                            @endif

                        </div>

                    </div>


                    <div class="p-6">

                        @if ($template->latestVersion)

                            <div
                                class="
                                    max-h-80 overflow-y-auto
                                    whitespace-pre-wrap rounded-xl
                                    border border-gray-200
                                    bg-gray-50 p-5
                                    font-mono text-sm leading-6
                                    text-gray-700
                                "
                            >{{ $template->latestVersion->content }}</div>

                            <a
                                href="{{ route('admin.prompt-templates.show', $template) }}#create-version-form"
                                class="
                                    group mt-4 flex w-full items-center
                                    justify-between gap-4 rounded-xl
                                    border border-red-200 bg-red-50 p-4
                                    text-red-900 shadow-sm transition
                                    hover:border-red-300 hover:bg-red-100
                                    focus:outline-none focus:ring-2
                                    focus:ring-red-500 focus:ring-offset-2
                                "
                                aria-label="Go to the Create New Version form"
                            >
                                <span class="flex items-center gap-3">
                                    <span
                                        class="
                                            flex h-10 w-10 shrink-0 items-center
                                            justify-center rounded-full bg-red-100
                                            text-lg font-bold text-red-700
                                        "
                                        aria-hidden="true"
                                    >
                                        !
                                    </span>
                                    <span>
                                        <span class="block text-sm font-semibold">
                                            To change the prompt content, create a new version.
                                        </span>
                                        <span class="mt-1 block text-sm text-red-700">
                                            The current version will remain available in the version history.
                                        </span>
                                    </span>
                                </span>

                                <span
                                    class="
                                        inline-flex shrink-0 items-center gap-2
                                        rounded-lg bg-red-600 px-4 py-2
                                        text-sm font-semibold text-white
                                        transition group-hover:bg-red-700
                                    "
                                >
                                    Create New Version
                                    <span class="text-lg leading-none" aria-hidden="true">→</span>
                                </span>
                            </a>

                        @else

                            <div
                                class="
                                    rounded-xl border border-yellow-200
                                    bg-yellow-50 p-4 text-sm text-yellow-800
                                "
                            >
                                No prompt version exists for this template.
                            </div>

                        @endif

                    </div>

                </div>


                {{-- Status --}}
                <div
                    class="
                        rounded-xl border border-gray-200
                        bg-white p-6 shadow-sm
                    "
                >

                    <div class="flex items-start gap-3">

                        <input
                            id="is_active"
                            name="is_active"
                            type="checkbox"
                            value="1"
                            @checked(old('is_active', $template->is_active))
                            class="
                                mt-1 rounded border-gray-300
                                text-indigo-600 shadow-sm
                                focus:ring-indigo-500
                            "
                        >

                        <div>

                            <label
                                for="is_active"
                                class="text-sm font-semibold text-gray-900"
                            >
                                Active Prompt Template
                            </label>

                            <p class="mt-1 text-sm text-gray-500">
                                Active templates can be used for AI risk assessment.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3">

                    <a
                        href="{{ route('admin.prompt-templates.index') }}"
                        class="
                            rounded-lg border border-gray-300
                            bg-white px-5 py-2.5
                            text-sm font-semibold text-gray-700
                            transition hover:bg-gray-50
                        "
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="
                            rounded-lg bg-indigo-600
                            px-5 py-2.5
                            text-sm font-semibold text-white
                            shadow-sm transition
                            hover:bg-indigo-700
                        "
                    >
                        Update Template
                    </button>

                </div>

            </form>

        </div>

    </div>
</x-app-layout>