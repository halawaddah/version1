@php
    $currentUser = auth()->user();

    $roleName = $currentUser->assignedRole?->name
        ?? ($currentUser->isAdmin() ? 'Administrator' : null);
@endphp

<header
    class="
        sticky top-0 z-40
        flex h-20 shrink-0 items-center justify-between
        border-b border-slate-200/80
        bg-white/90 px-4
        shadow-sm shadow-slate-950/[0.02]
        backdrop-blur-xl
        sm:px-6 lg:px-8
    "
>
    {{-- Left Section --}}
    <div class="flex min-w-0 items-center gap-3 sm:gap-4">

        {{-- Sidebar Toggle --}}
        <button
            type="button"
            @click="sidebarOpen = ! sidebarOpen"
            class="
                group inline-flex h-10 w-10 shrink-0
                items-center justify-center
                rounded-xl border border-slate-200
                bg-white text-slate-600
                shadow-sm
                transition duration-200
                hover:border-indigo-200
                hover:bg-indigo-50
                hover:text-indigo-600
                focus:outline-none
                focus:ring-2
                focus:ring-indigo-500
                focus:ring-offset-2
            "
            aria-label="Toggle navigation"
            :aria-expanded="sidebarOpen.toString()"
        >
            <svg
                class="h-5 w-5 transition-transform duration-200"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M4 6h16" />
                <path d="M4 12h16" />
                <path d="M4 18h16" />
            </svg>
        </button>

        {{-- Application Identity --}}
        <div class="min-w-0">
            <p
                class="
                    truncate text-xs font-medium
                    uppercase tracking-wider
                    text-slate-400
                    sm:text-[13px]
                "
            >
                AI-Based User Story
            </p>

            <p
                class="
                    truncate text-sm font-bold
                    tracking-tight text-slate-900
                    sm:text-base
                "
            >
                Risk Assessment Tool
            </p>
        </div>
    </div>

    {{-- Right Section --}}
    <div class="flex shrink-0 items-center gap-2 sm:gap-3">

        {{-- User Information --}}
        <div
            class="
                hidden items-center gap-3
                rounded-xl px-2 py-1.5
                sm:flex
            "
        >
            {{-- Avatar --}}
            <div
                class="
                    flex h-9 w-9 shrink-0
                    items-center justify-center
                    rounded-xl
                    bg-gradient-to-br
                    from-indigo-500 to-violet-600
                    text-sm font-bold uppercase
                    text-white
                    shadow-sm
                "
                aria-hidden="true"
            >
                {{ mb_substr($currentUser->name, 0, 1) }}
            </div>

            {{-- Name & Role --}}
            <div class="hidden min-w-0 md:block">
                <p
                    class="
                        max-w-44 truncate
                        text-sm font-semibold
                        leading-5 text-slate-800
                    "
                >
                    {{ $currentUser->name }}
                </p>

                <div class="flex items-center gap-1.5">
                    @if($roleName)
                        <span
                            class="
                                inline-block h-1.5 w-1.5
                                shrink-0 rounded-full
                                bg-emerald-500
                            "
                            aria-hidden="true"
                        ></span>

                        <p
                            class="
                                max-w-40 truncate
                                text-xs font-medium
                                text-slate-500
                            "
                        >
                            {{ $roleName }}
                        </p>
                    @else
                        <p
                            class="
                                max-w-40 truncate
                                text-xs text-slate-500
                            "
                        >
                            {{ $currentUser->email }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Divider --}}
        <div
            class="hidden h-8 w-px bg-slate-200 sm:block"
            aria-hidden="true"
        ></div>

        {{-- Logout --}}
        <form
            method="POST"
            action="{{ route('logout') }}"
        >
            @csrf

            <button
                type="submit"
                class="
                    group inline-flex h-10 items-center
                    justify-center gap-2
                    rounded-xl border border-slate-200
                    bg-white px-3
                    text-sm font-semibold
                    text-slate-600
                    shadow-sm
                    transition duration-200
                    hover:border-red-200
                    hover:bg-red-50
                    hover:text-red-600
                    focus:outline-none
                    focus:ring-2
                    focus:ring-red-500
                    focus:ring-offset-2
                    sm:px-3.5
                "
                aria-label="Log out"
                title="Log out"
            >
                <svg
                    class="
                        h-[18px] w-[18px]
                        transition-transform duration-200
                        group-hover:translate-x-0.5
                    "
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M10 17l5-5-5-5" />
                    <path d="M15 12H3" />
                    <path d="M21 19V5a2 2 0 0 0-2-2h-6" />
                </svg>

                <span class="hidden lg:inline">
                    Logout
                </span>
            </button>
        </form>
    </div>
</header>