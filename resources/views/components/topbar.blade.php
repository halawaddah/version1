<header
    class="
        sticky top-0 z-30
        flex h-20 items-center justify-between
        border-b border-slate-200
        bg-white/95 px-4 backdrop-blur
        sm:px-6 lg:px-8
    "
>

    {{-- Left --}}
    <div class="flex min-w-0 items-center gap-4">

        {{-- Toggle Sidebar --}}
        <button
            type="button"
            @click="sidebarOpen = ! sidebarOpen"
            class="
                flex h-11 w-11 shrink-0 items-center justify-center
                rounded-xl border border-slate-200
                bg-white text-xl text-slate-600
                shadow-sm transition
                hover:border-indigo-200
                hover:bg-indigo-50
                hover:text-indigo-600
            "
            aria-label="Toggle navigation"
        >
            ☰
        </button>

        <div class="min-w-0">

            <div class="truncate text-xs font-medium text-slate-500 sm:text-sm">
                AI-Based User Story
            </div>

            <div class="truncate font-bold text-slate-900">
                Risk Assessment Tool
            </div>

        </div>

    </div>


    {{-- Right --}}
    <div class="flex items-center gap-3">

        @if(auth()->user()->isAdmin())

            <span
                class="
                    hidden rounded-full
                    bg-violet-50 px-3 py-1.5
                    text-xs font-semibold text-violet-700
                    md:inline-flex
                "
            >
                Administrator
            </span>

        @endif


        <div class="hidden text-right sm:block">

            <div class="text-sm font-semibold text-slate-800">
                {{ auth()->user()->name }}
            </div>

            <div class="max-w-48 truncate text-xs text-slate-500">
                {{ auth()->user()->email }}
            </div>

        </div>


        <form
            method="POST"
            action="{{ route('logout') }}"
        >
            @csrf

            <button
                type="submit"
                class="
                    rounded-xl border border-slate-200
                    bg-white px-4 py-2.5
                    text-sm font-semibold text-slate-600
                    transition
                    hover:border-red-200
                    hover:bg-red-50
                    hover:text-red-600
                "
            >
                Logout
            </button>

        </form>

    </div>

</header>