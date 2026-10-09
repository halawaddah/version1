<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Edit AI Model Configuration
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Update the LLM provider, model, API connection, and request parameters.
                </p>
            </div>

            <a
                href="{{ route('admin.ai-model-configs.index') }}"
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
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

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
                action="{{ route('admin.ai-model-configs.update', $config) }}"
                class="space-y-6"
            >
                @csrf
                @method('PUT')

                {{-- ================================================= --}}
                {{-- Model Configuration                               --}}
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
                            Model Configuration
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Update the AI provider and model used for User Story analysis.
                        </p>
                    </div>

                    <div class="space-y-6 p-6">

                        {{-- Configuration Name --}}
                        <div>
                            <label
                                for="name"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Configuration Name
                                <span class="text-red-500">*</span>
                            </label>

                            <input
                                id="name"
                                name="name"
                                type="text"
                                required
                                value="{{ old('name', $config->name) }}"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                            {{-- Provider --}}
                            <div>
                                <label
                                    for="provider"
                                    class="block text-sm font-semibold text-gray-700"
                                >
                                    LLM Provider
                                    <span class="text-red-500">*</span>
                                </label>

                                <select
                                    id="provider"
                                    name="provider"
                                    required
                                    class="
                                        mt-2 block w-full rounded-lg
                                        border-gray-300 shadow-sm
                                        focus:border-indigo-500
                                        focus:ring-indigo-500
                                    "
                                >
                                    <option value="">
                                        Select Provider
                                    </option>

                                    <option
                                        value="openai"
                                        @selected(old('provider', $config->provider) === 'openai')
                                    >
                                        OpenAI
                                    </option>

                                    <option
                                        value="anthropic"
                                        @selected(old('provider', $config->provider) === 'anthropic')
                                    >
                                        Anthropic
                                    </option>

                                    <option
                                        value="gemini"
                                        @selected(old('provider', $config->provider) === 'gemini')
                                    >
                                        Google Gemini
                                    </option>

                                    <option
                                        value="openai-compatible"
                                        @selected(old('provider', $config->provider) === 'openai-compatible')
                                    >
                                        OpenAI-Compatible API
                                    </option>
                                </select>
                            </div>

                            {{-- Model --}}
                            <div>
                                <label
                                    for="model"
                                    class="block text-sm font-semibold text-gray-700"
                                >
                                    Model
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    id="model"
                                    name="model"
                                    type="text"
                                    required
                                    value="{{ old('model', $config->model) }}"
                                    class="
                                        mt-2 block w-full rounded-lg
                                        border-gray-300 shadow-sm
                                        focus:border-indigo-500
                                        focus:ring-indigo-500
                                    "
                                >
                            </div>

                        </div>

                    </div>
                </div>

                {{-- ================================================= --}}
                {{-- API Connection                                    --}}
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
                            API Connection
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Update the connection settings for the LLM API.
                        </p>
                    </div>

                    <div class="space-y-6 p-6">

                        {{-- API Key --}}
                        <div>
                            <label
                                for="api_key"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                API Key
                            </label>

                            <input
                                id="api_key"
                                name="api_key"
                                type="text"
                                value=""
                                autocomplete="off"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                spellcheck="false"
                                placeholder="Leave blank to keep the current API key"
                                style="-webkit-text-security: disc;"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >

                            @if (filled($config->getRawOriginal('api_key')))
                                <div
                                    class="
                                        mt-2 rounded-lg border border-green-200
                                        bg-green-50 p-3
                                        text-xs text-green-800
                                    "
                                >
                                    🔒 An API key is currently configured.
                                    Leave this field blank to keep the existing encrypted key.
                                </div>
                            @else
                                <div
                                    class="
                                        mt-2 rounded-lg border border-yellow-200
                                        bg-yellow-50 p-3
                                        text-xs text-yellow-800
                                    "
                                >
                                    No API key is currently configured.
                                </div>
                            @endif
                        </div>

                        {{-- Base URL --}}
                        <div>
                            <label
                                for="base_url"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Base URL
                            </label>

                            <input
                                id="base_url"
                                name="base_url"
                                type="url"
                                value="{{ old('base_url', $config->base_url) }}"
                                placeholder="https://api.example.com/v1"
                                class="
                                    mt-2 block w-full rounded-lg
                                    border-gray-300 shadow-sm
                                    focus:border-indigo-500
                                    focus:ring-indigo-500
                                "
                            >

                            <p class="mt-2 text-xs text-gray-500">
                                Optional. Leave blank when using the provider's default endpoint.
                            </p>
                        </div>

                    </div>
                </div>

                {{-- ================================================= --}}
                {{-- Request Parameters                                --}}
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
                            Request Parameters
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Configure optional parameters sent with each LLM request.
                        </p>
                    </div>

                    <div class="p-6">

                        <label
                            for="request_parameters"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Parameters JSON
                        </label>

                        <textarea
                            id="request_parameters"
                            name="request_parameters"
                            rows="8"
                            spellcheck="false"
                            class="
                                mt-2 block w-full rounded-lg
                                border-gray-300 font-mono text-sm
                                shadow-sm
                                focus:border-indigo-500
                                focus:ring-indigo-500
                            "
                        >{{ old(
                            'request_parameters',
                            $config->request_parameters
                                ? json_encode(
                                    $config->request_parameters,
                                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                                )
                                : ''
                        ) }}</textarea>

                        <p class="mt-2 text-xs text-gray-500">
                            Must contain valid JSON.
                        </p>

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
                            @checked(old('is_active', $config->is_active))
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
                                Active Configuration
                            </label>

                            <p class="mt-1 text-sm text-gray-500">
                                Activating this configuration will automatically
                                deactivate any other active AI model configuration.
                            </p>
                        </div>

                    </div>
                </div>

                {{-- ================================================= --}}
                {{-- Actions                                           --}}
                {{-- ================================================= --}}

                <div class="flex items-center justify-end gap-3">

                    <a
                        href="{{ route('admin.ai-model-configs.index') }}"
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
                        Update Configuration
                    </button>

                </div>

            </form>

        </div>
    </div>
</x-app-layout>