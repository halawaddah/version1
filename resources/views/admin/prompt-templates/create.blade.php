<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">

            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Add Prompt Template
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Create a predefined prompt for AI-based User Story risk analysis.
                </p>
            </div>

            <a
                href="{{ route('admin.prompt-templates.index') }}"
                class="
                    inline-flex items-center rounded-lg
                    border border-gray-300 bg-white
                    px-4 py-2 text-sm font-semibold text-gray-700
                    shadow-sm transition
                    hover:bg-gray-50
                "
            >
                Back
            </a>

        </div>
    </x-slot>


    <div class="py-8">

        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">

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


            <form
                method="POST"
                action="{{ route('admin.prompt-templates.store') }}"
                class="space-y-6"
            >
                @csrf


                {{-- ================================================= --}}
                {{-- Template Information                              --}}
                {{-- ================================================= --}}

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
                            Define the name and purpose of this AI prompt template.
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
                                value="{{ old('name') }}"
                                required
                                placeholder="Example: User Story Risk Analysis"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >

                            <p class="mt-2 text-xs text-gray-500">
                                A clear name used to identify the prompt template.
                            </p>
                        </div>


                        {{-- Slug --}}
                        <div>
                            <label
                                for="slug"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Slug
                            </label>

                            <input
                                id="slug"
                                name="slug"
                                type="text"
                                value="{{ old('slug') }}"
                                placeholder="user-story-risk-analysis"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >

                            <p class="mt-2 text-xs text-gray-500">
                                Optional. Leave blank and the system will generate it automatically
                                from the template name.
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
                                rows="3"
                                placeholder="Describe when and why this prompt is used."
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >{{ old('description') }}</textarea>
                        </div>

                    </div>

                </div>


                {{-- ================================================= --}}
                {{-- Prompt Content                                    --}}
                {{-- ================================================= --}}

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
                                    Prompt Content
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    This content will be stored as
                                    <strong>Version 1</strong>.
                                </p>
                            </div>

                            <span
                                class="
                                    rounded-full bg-indigo-50
                                    px-3 py-1 text-xs font-semibold
                                    text-indigo-700
                                "
                            >
                                Version 1
                            </span>

                        </div>

                    </div>


                    <div class="space-y-4 p-6">

                        <label
                            for="content"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Prompt
                            <span class="text-red-500">*</span>
                        </label>

                        <textarea
                            id="content"
                            name="content"
                            rows="18"
                            required
                            spellcheck="false"
                            placeholder="Enter the AI risk analysis prompt here..."
                            class="
                                mt-2 block w-full rounded-lg
                                border-gray-300
                                font-mono text-sm leading-6
                                shadow-sm
                                focus:border-indigo-500
                                focus:ring-indigo-500
                            "
                        >{{ old('content') }}</textarea>


                        <div
                            class="
                                rounded-xl border border-blue-200
                                bg-blue-50 p-4
                            "
                        >
                            <h4 class="text-sm font-semibold text-blue-900">
                                Sprint 2 Prompt Requirements
                            </h4>

                            <p class="mt-2 text-sm leading-6 text-blue-800">
                                The prompt should instruct the LLM to analyze the User Story,
                                identify potential risks, evaluate the six predefined risk
                                dimensions, provide risk finding types and descriptions,
                                technical details, and an AI explanation.
                            </p>
                        </div>


                        {{-- Risk Dimensions --}}
                        <div
                            class="
                                rounded-xl border border-gray-200
                                bg-gray-50 p-4
                            "
                        >
                            <h4 class="text-sm font-semibold text-gray-900">
                                Required Risk Dimensions
                            </h4>

                            <div
                                class="
                                    mt-3 grid grid-cols-1 gap-2
                                    text-sm text-gray-600
                                    sm:grid-cols-2
                                "
                            >
                                <div>• Technical Complexity</div>
                                <div>• Requirement Clarity</div>
                                <div>• Dependency Risk</div>
                                <div>• Security Risk</div>
                                <div>• Performance Risk</div>
                                <div>• Business Impact</div>
                            </div>
                        </div>

                    </div>

                </div>


                {{-- ================================================= --}}
                {{-- Status                                            --}}
                {{-- ================================================= --}}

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
                            @checked(old('is_active', true))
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
                                Active templates can be used when running
                                AI risk assessments.
                            </p>

                        </div>

                    </div>

                </div>


                {{-- ================================================= --}}
                {{-- Actions                                           --}}
                {{-- ================================================= --}}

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
                            focus:outline-none
                            focus:ring-2
                            focus:ring-indigo-500
                            focus:ring-offset-2
                        "
                    >
                        Save Prompt Template
                    </button>

                </div>

            </form>

        </div>

    </div>
</x-app-layout>