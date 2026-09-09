<aside
    x-cloak
    x-show="sidebarOpen"

    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="-translate-x-full"
    x-transition:enter-end="translate-x-0"

    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="translate-x-0"
    x-transition:leave-end="-translate-x-full"

    class="
        fixed inset-y-0 left-0 z-50
        flex w-72 shrink-0 flex-col
        border-r border-slate-800
        bg-slate-950 text-white
        lg:static
    "
>

    {{-- ========================================================= --}}
    {{-- Brand / Logo                                              --}}
    {{-- ========================================================= --}}

    <div
        class="
            flex h-20 items-center justify-between
            border-b border-slate-800 px-5
        "
    >

        <a
            href="{{ route('dashboard') }}"
            class="flex min-w-0 items-center gap-3"
        >

            <div
                class="
                    flex h-11 w-11 shrink-0 items-center justify-center
                    rounded-xl
                    bg-gradient-to-br from-indigo-500 to-violet-600
                    font-bold text-white
                    shadow-lg shadow-indigo-950/30
                "
            >
                AI
            </div>

            <div class="min-w-0">

                <div class="truncate font-bold text-white">
                    Risk Intelligence
                </div>

                <div class="truncate text-xs text-slate-400">
                    User Story Assessment
                </div>

            </div>

        </a>


        {{-- Close Sidebar --}}
        <button
            type="button"
            @click="sidebarOpen = false"
            class="
                flex h-9 w-9 items-center justify-center
                rounded-lg text-slate-400
                transition
                hover:bg-slate-800 hover:text-white
            "
            aria-label="Close sidebar"
        >
            ✕
        </button>

    </div>


    {{-- ========================================================= --}}
    {{-- Navigation                                                --}}
    {{-- ========================================================= --}}

    <nav class="flex-1 overflow-y-auto px-4 py-6">


        {{-- ===================================================== --}}
        {{-- Section 1: Workspace - Sprint 1                       --}}
        {{-- ===================================================== --}}

        <div
            class="
                mb-2 px-3
                text-xs font-semibold uppercase
                tracking-wider text-slate-500
            "
        >
            Workspace
        </div>

        <div class="space-y-1">


            {{-- Dashboard --}}
            <a
                href="{{ route('dashboard') }}"
                class="
                    flex items-center gap-3
                    rounded-xl px-3 py-3
                    text-sm font-medium
                    transition

                    {{ request()->routeIs('dashboard')
                        ? 'bg-indigo-600 text-white shadow-sm'
                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                    }}
                "
            >
                <span class="text-lg">
                    ▦
                </span>

                <span>
                    Dashboard
                </span>
            </a>


            {{-- Projects --}}
            @if(
                Route::has('projects.index')
                && auth()->user()?->hasPermission('projects.view')
            )

                <a
                    href="{{ route('projects.index') }}"
                    class="
                        flex items-center gap-3
                        rounded-xl px-3 py-3
                        text-sm font-medium
                        transition

                        {{ request()->routeIs('projects.*')
                            ? 'bg-indigo-600 text-white'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                        }}
                    "
                >
                    <span class="text-lg">
                        ▣
                    </span>

                    <span>
                        Projects
                    </span>
                </a>

            @endif


            {{-- User Stories --}}
            @if(
                Route::has('user-stories.index')
                && auth()->user()?->hasPermission('user-stories.view')
            )

                <a
                    href="{{ route('user-stories.index') }}"
                    class="
                        flex items-center gap-3
                        rounded-xl px-3 py-3
                        text-sm font-medium
                        transition

                        {{ request()->routeIs('user-stories.*')
                            ? 'bg-indigo-600 text-white'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                        }}
                    "
                >
                    <span class="text-lg">
                        ☷
                    </span>

                    <span>
                        User Stories
                    </span>
                </a>

            @endif

        </div>


        {{-- ===================================================== --}}
        {{-- Section 2: Risk Management - Sprint 2                 --}}
        {{-- ===================================================== --}}

        @if(
            auth()->user()?->hasPermission('risk-assessments.view')
            || auth()->user()?->hasPermission('risk-assessments.run')
        )

            <div
                class="
                    mb-2 mt-8 px-3
                    text-xs font-semibold uppercase
                    tracking-wider text-slate-500
                "
            >
                Risk Management
            </div>


            <div class="space-y-1">


                {{-- Risk Assessments - Sprint 2 --}}
                @if(Route::has('risk-assessments.index'))

                    <a
                        href="{{ route('risk-assessments.index') }}"
                        class="
                            flex items-center gap-3
                            rounded-xl px-3 py-3
                            text-sm font-medium
                            transition

                            {{ request()->routeIs('risk-assessments.*')
                                ? 'bg-indigo-600 text-white'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            }}
                        "
                    >
                        <span class="text-lg">
                            ◈
                        </span>

                        <span>
                            Risk Assessments
                        </span>
                    </a>

                @else

                    <div
                        class="
                            flex cursor-not-allowed items-center gap-3
                            rounded-xl px-3 py-3
                            text-sm text-slate-600
                        "
                        title="This feature belongs to Sprint 2 and is not implemented yet."
                    >
                        <span class="text-lg">
                            ◈
                        </span>

                        <span class="flex-1">
                            Risk Assessments
                        </span>

                        <span
                            class="
                                rounded-full bg-slate-800
                                px-2 py-0.5
                                text-[10px] font-semibold
                                text-slate-500
                            "
                        >
                            Soon
                        </span>
                    </div>

                @endif


                {{--
                =========================================================
                Sprint 3 - Hidden Until EPC-03 Implementation
                =========================================================

                Risk Matrix must NOT appear in the current interfaces.

                When Sprint 3 starts, the Risk Matrix navigation item
                will be implemented here.

                =========================================================
                --}}

            </div>

        @endif


        {{-- ===================================================== --}}
        {{-- Section 3: Connections - Sprint 1                     --}}
        {{-- ===================================================== --}}

        @if(
            Route::has('integrations.index')
            && auth()->user()?->hasPermission('integrations.view')
        )

            <div
                class="
                    mb-2 mt-8 px-3
                    text-xs font-semibold uppercase
                    tracking-wider text-slate-500
                "
            >
                Connections
            </div>


            <div class="space-y-1">

                <a
                    href="{{ route('integrations.index') }}"
                    class="
                        flex items-center gap-3
                        rounded-xl px-3 py-3
                        text-sm font-medium
                        transition

                        {{ request()->routeIs('integrations.*')
                            ? 'bg-indigo-600 text-white'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                        }}
                    "
                >
                    <span class="text-lg">
                        ↔
                    </span>

                    <span>
                        Integrations
                    </span>
                </a>

            </div>

        @endif


        {{-- ===================================================== --}}
        {{-- Section 4: Administration - Sprint 1                  --}}
        {{-- ===================================================== --}}

        @if(
            auth()->user()?->hasPermission('users.view')
            || auth()->user()?->hasPermission('roles.view')
            || auth()->user()?->hasPermission('permissions.manage')
        )

            <div
                class="
                    mb-2 mt-8 px-3
                    text-xs font-semibold uppercase
                    tracking-wider text-slate-500
                "
            >
                Administration
            </div>


            <div class="space-y-1">


                {{-- Users --}}
                @if(
                    Route::has('admin.users.index')
                    && auth()->user()?->hasPermission('users.view')
                )

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="
                            flex items-center gap-3
                            rounded-xl px-3 py-3
                            text-sm font-medium
                            transition

                            {{ request()->routeIs('admin.users.*')
                                ? 'bg-indigo-600 text-white'
                                : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            }}
                        "
                    >
                        <span class="text-lg">
                            👥
                        </span>

                        <span>
                            Users
                        </span>
                    </a>

                @endif


                {{-- Roles & Permissions --}}
                @if(
                    Route::has('admin.roles.index')
                    && auth()->user()?->hasPermission('roles.view')
                )

                    <a
                        href="{{ route('admin.roles.index') }}"
                        class="
                            flex items-center gap-3
                            rounded-xl px-3 py-3
                            text-sm font-medium
                            transition

                            {{ request()->routeIs('admin.roles.*')
                                || request()->routeIs('admin.permissions.*')
                                    ? 'bg-indigo-600 text-white'
                                    : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                            }}
                        "
                    >
                        <span class="text-lg">
                            🔐
                        </span>

                        <span>
                            Roles & Permissions
                        </span>
                    </a>

                @endif

            </div>

        @endif


        {{--
        =========================================================
        Future Navigation - Hidden
        =========================================================

        Sprint 3:
        - Risk Matrix
        - Risk Dashboard
        - Mitigations
        - Reports

        Sprint 4:
        - AI Review
        - Human Validation
        - Audit Trail

        Sprint 5:
        - Monitoring
        - System Logs

        =========================================================
        --}}

    </nav>


    {{-- ========================================================= --}}
    {{-- Current User                                              --}}
    {{-- ========================================================= --}}

    <div class="border-t border-slate-800 p-4">

        <a
            href="{{ route('profile.edit') }}"
            class="
                flex items-center gap-3
                rounded-xl p-3
                transition
                hover:bg-slate-800
            "
        >

            {{-- User Avatar --}}
            <div
                class="
                    flex h-10 w-10 shrink-0
                    items-center justify-center
                    rounded-full
                    bg-gradient-to-br
                    from-indigo-500 to-violet-600
                    font-bold text-white
                "
            >
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>


            {{-- User Information --}}
            <div class="min-w-0 flex-1">

                <div
                    class="
                        truncate
                        text-sm font-semibold
                        text-white
                    "
                >
                    {{ auth()->user()->name }}
                </div>

                <div
                    class="
                        truncate
                        text-xs capitalize
                        text-slate-500
                    "
                >
                    {{ str_replace('-', ' ', auth()->user()->role) }}
                </div>

            </div>


            {{-- Profile Arrow --}}
            <span class="text-slate-600">
                ›
            </span>

        </a>

    </div>

</aside>