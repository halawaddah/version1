<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    AI Model Configuration
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Manage LLM providers, models, API connections, and request parameters.
                </p>
            </div>

            <a
                href="{{ route('admin.ai-model-configs.create') }}"
                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
            >
                + Add Configuration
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
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 -translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="
                        mb-6 flex items-start justify-between gap-4
                        rounded-xl border border-green-200
                        bg-green-50 px-5 py-4
                        shadow-sm
                    "
                    role="alert"
                >
                    <div class="flex items-start gap-3">

                        {{-- Success Icon --}}
                        <div
                            class="
                                flex h-10 w-10 shrink-0
                                items-center justify-center
                                rounded-full bg-green-100
                                text-lg font-bold text-green-700
                            "
                        >
                            ✓
                        </div>

                        {{-- Message --}}
                        <div>
                            <h3 class="text-sm font-semibold text-green-900">
                                Operation Completed Successfully
                            </h3>

                            <p class="mt-1 text-sm text-green-700">
                                {{ session('success') }}
                            </p>
                        </div>

                    </div>

                    {{-- Close Button --}}
                    <button
                        type="button"
                        @click="show = false"
                        class="
                            flex h-8 w-8 shrink-0 items-center
                            justify-center rounded-lg
                            text-green-600 transition
                            hover:bg-green-100 hover:text-green-900
                        "
                        aria-label="Close success message"
                    >
                        ✕
                    </button>
                </div>
            @endif


            {{-- ===================================================== --}}
            {{-- Information Card                                      --}}
            {{-- ===================================================== --}}

            <div class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-start gap-3">

                    <div
                        class="
                            flex h-10 w-10 shrink-0
                            items-center justify-center
                            rounded-lg bg-indigo-100
                            font-semibold text-indigo-700
                        "
                    >
                        AI
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-900">
                            LLM Connection Settings
                        </h3>

                        <p class="mt-1 text-sm leading-6 text-gray-600">
                            Configure the AI model used by the system to analyze User Stories.
                            API keys are stored securely and are never displayed in this interface.
                            Only one configuration can be active at a time.
                        </p>
                    </div>

                </div>
            </div>


            {{-- ===================================================== --}}
            {{-- Configuration Table                                   --}}
            {{-- ===================================================== --}}

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                {{-- Table Header --}}
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">

                        <div>
                            <h3 class="font-semibold text-gray-900">
                                Model Configurations
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $configs->count() }}
                                {{ $configs->count() === 1 ? 'configuration' : 'configurations' }}
                            </p>
                        </div>

                    </div>
                </div>


                {{-- ================================================= --}}
                {{-- Empty State                                       --}}
                {{-- ================================================= --}}

                @if ($configs->isEmpty())

                    <div class="px-6 py-16 text-center">

                        <div
                            class="
                                mx-auto flex h-14 w-14
                                items-center justify-center
                                rounded-full bg-gray-100
                                text-lg font-bold text-gray-500
                            "
                        >
                            AI
                        </div>

                        <h3 class="mt-4 text-base font-semibold text-gray-900">
                            No AI model configuration found
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                            Add an LLM configuration before running AI-based risk assessments.
                        </p>

                        <a
                            href="{{ route('admin.ai-model-configs.create') }}"
                            class="
                                mt-5 inline-flex items-center
                                rounded-lg bg-indigo-600
                                px-4 py-2
                                text-sm font-semibold text-white
                                transition hover:bg-indigo-700
                            "
                        >
                            Add First Configuration
                        </a>

                    </div>

                @else

                    {{-- ============================================= --}}
                    {{-- Configurations                                --}}
                    {{-- ============================================= --}}

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">
                                <tr>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold
                                            uppercase tracking-wider
                                            text-gray-500
                                        "
                                    >
                                        Configuration
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold
                                            uppercase tracking-wider
                                            text-gray-500
                                        "
                                    >
                                        Provider / Model
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold
                                            uppercase tracking-wider
                                            text-gray-500
                                        "
                                    >
                                        API Connection
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-left
                                            text-xs font-semibold
                                            uppercase tracking-wider
                                            text-gray-500
                                        "
                                    >
                                        Status
                                    </th>

                                    <th
                                        class="
                                            px-6 py-3 text-right
                                            text-xs font-semibold
                                            uppercase tracking-wider
                                            text-gray-500
                                        "
                                    >
                                        Actions
                                    </th>

                                </tr>
                            </thead>


                            <tbody class="divide-y divide-gray-100 bg-white">

                                @foreach ($configs as $config)

                                    <tr class="transition hover:bg-gray-50">

                                        {{-- Configuration --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            <div class="font-semibold text-gray-900">
                                                {{ $config->name }}
                                            </div>

                                            <div class="mt-1 text-xs text-gray-500">
                                                Updated {{ $config->updated_at->diffForHumans() }}
                                            </div>

                                        </td>


                                        {{-- Provider / Model --}}
                                        <td class="px-6 py-4">

                                            <div class="text-sm font-medium text-gray-900">
                                                {{ ucfirst($config->provider) }}
                                            </div>

                                            <div class="mt-1 text-sm text-gray-500">
                                                {{ $config->model }}
                                            </div>

                                        </td>


                                        {{-- API Connection --}}
                                        <td class="px-6 py-4">

                                            <div class="text-sm text-gray-700">

                                                @if ($config->base_url)

                                                    <span
                                                        class="block max-w-xs truncate"
                                                        title="{{ $config->base_url }}"
                                                    >
                                                        {{ $config->base_url }}
                                                    </span>

                                                @else

                                                    <span class="text-gray-400">
                                                        Default provider endpoint
                                                    </span>

                                                @endif

                                            </div>


                                            <div class="mt-1">

                                                @if (filled($config->getRawOriginal('api_key')))

                                                    <span
                                                        class="
                                                            inline-flex rounded-full
                                                            bg-green-50 px-2 py-1
                                                            text-xs font-medium
                                                            text-green-700
                                                        "
                                                    >
                                                        API Key configured
                                                    </span>

                                                @else

                                                    <span
                                                        class="
                                                            inline-flex rounded-full
                                                            bg-yellow-50 px-2 py-1
                                                            text-xs font-medium
                                                            text-yellow-700
                                                        "
                                                    >
                                                        No API Key
                                                    </span>

                                                @endif

                                            </div>

                                        </td>


                                        {{-- Status --}}
                                        <td class="whitespace-nowrap px-6 py-4">

                                            @if ($config->is_active)

                                                <span
                                                    class="
                                                        inline-flex items-center gap-2
                                                        rounded-full bg-green-100
                                                        px-3 py-1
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
                                                        inline-flex items-center gap-2
                                                        rounded-full bg-gray-100
                                                        px-3 py-1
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


                                        {{-- Actions --}}
                                        <td class="whitespace-nowrap px-6 py-4 text-right">

                                            <div class="flex items-center justify-end gap-2">

                                                {{-- Edit --}}
                                                <a
                                                    href="{{ route('admin.ai-model-configs.edit', $config) }}"
                                                    class="
                                                        rounded-lg border border-gray-300
                                                        px-3 py-2
                                                        text-xs font-semibold
                                                        text-gray-700
                                                        transition hover:bg-gray-50
                                                    "
                                                >
                                                    Edit
                                                </a>


                                                {{-- Activate / Deactivate --}}
                                                @if ($config->is_active)

                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.ai-model-configs.deactivate', $config) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <button
                                                            type="submit"
                                                            class="
                                                                rounded-lg border border-yellow-300
                                                                bg-yellow-50 px-3 py-2
                                                                text-xs font-semibold
                                                                text-yellow-700
                                                                transition hover:bg-yellow-100
                                                            "
                                                        >
                                                            Deactivate
                                                        </button>
                                                    </form>

                                                @else

                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.ai-model-configs.activate', $config) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <button
                                                            type="submit"
                                                            class="
                                                                rounded-lg border border-green-300
                                                                bg-green-50 px-3 py-2
                                                                text-xs font-semibold
                                                                text-green-700
                                                                transition hover:bg-green-100
                                                            "
                                                        >
                                                            Activate
                                                        </button>
                                                    </form>

                                                @endif


                                                {{-- Delete --}}
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.ai-model-configs.destroy', $config) }}"
                                                    onsubmit="return confirm(
                                                        'Are you sure you want to delete this AI model configuration?'
                                                    );"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class="
                                                            rounded-lg border border-red-200
                                                            bg-red-50 px-3 py-2
                                                            text-xs font-semibold
                                                            text-red-700
                                                            transition hover:bg-red-100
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