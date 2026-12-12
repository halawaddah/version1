@php
    $user = auth()->user();

    /*
    |--------------------------------------------------------------------------
    | Navigation Visibility
    |--------------------------------------------------------------------------
    |
    | Keep permission and route checks in one place so the navigation markup
    | remains readable and consistent.
    |
    */

    $canViewProjects = Route::has('projects.index')
        && $user?->hasPermission('projects.view');

    $canViewUserStories = Route::has('user-stories.index')
        && $user?->hasPermission('user-stories.view');

    $canViewRiskDashboard = Route::has('risk-dashboard.index')
        && $user?->hasPermission('dashboard.risks.view');

    $canGenerateReports = Route::has('risk-reports.index')
        && $user?->hasPermission('reports.generate');

    $canViewRiskAssessments = Route::has('risk-assessments.index')
        && $user?->hasPermission('risk-assessments.view');

    $canViewIntegrations = Route::has('integrations.index')
        && $user?->hasPermission('integrations.view');

    $canManageAiModels = Route::has('admin.ai-model-configs.index')
        && $user?->hasPermission('ai-model-config.manage');

    $canManagePromptTemplates = Route::has('admin.prompt-templates.index')
        && $user?->hasPermission('prompt-templates.manage');

    $canViewUsers = Route::has('admin.users.index')
        && $user?->hasPermission('users.view');

    $canViewRoles = Route::has('admin.roles.index')
        && $user?->hasPermission('roles.view');

    $canManagePermissions = Route::has('admin.permissions.index')
        && $user?->hasPermission('permissions.manage');

    $showAdministration = $canManageAiModels
        || $canManagePromptTemplates
        || $canViewUsers
        || $canViewRoles
        || $canManagePermissions;

    $rolesPermissionsUrl = $canViewRoles
        ? route('admin.roles.index')
        : ($canManagePermissions
            ? route('admin.permissions.index')
            : null);
@endphp

<aside
    x-cloak
    x-show="sidebarOpen"
    x-transition:enter="transition-transform duration-300 ease-out"
    x-transition:enter-start="-translate-x-full"
    x-transition:enter-end="translate-x-0"
    x-transition:leave="transition-transform duration-200 ease-in"
    x-transition:leave-start="translate-x-0"
    x-transition:leave-end="-translate-x-full"
    class="
        fixed inset-y-0 left-0 z-50
        flex w-72 shrink-0 flex-col
        border-r border-slate-800/80
        bg-slate-950 text-white
        shadow-2xl shadow-slate-950/20
        lg:static lg:z-auto lg:shadow-none
    "
    aria-label="Main navigation"
>
    {{-- ============================================================
        Brand
    ============================================================ --}}
    <div
        class="
            flex h-20 shrink-0 items-center justify-between
            border-b border-slate-800/80
            px-5
        "
    >
        <a
            href="{{ route('dashboard') }}"
            class="
                group flex min-w-0 items-center gap-3
                rounded-xl
                focus:outline-none
                focus:ring-2
                focus:ring-indigo-400
                focus:ring-offset-2
                focus:ring-offset-slate-950
            "
            aria-label="Go to dashboard"
        >
            <div
                class="
                    flex h-11 w-11 shrink-0
                    items-center justify-center
                    rounded-xl
                    bg-gradient-to-br
                    from-indigo-500 to-violet-600
                    text-sm font-bold tracking-tight
                    text-white
                    shadow-lg shadow-indigo-950/30
                    transition duration-200
                    group-hover:scale-[1.03]
                "
                aria-hidden="true"
            >
                AI
            </div>

            <div class="min-w-0">
                <p
                    class="
                        truncate text-sm font-bold
                        tracking-tight text-white
                    "
                >
                    Risk Intelligence
                </p>

                <p
                    class="
                        mt-0.5 truncate
                        text-xs font-medium
                        text-slate-400
                    "
                >
                    User Story Assessment
                </p>
            </div>
        </a>

        {{-- Mobile Close --}}
        <button
            type="button"
            @click="sidebarOpen = false"
            class="
                inline-flex h-9 w-9 shrink-0
                items-center justify-center
                rounded-lg text-slate-400
                transition duration-200
                hover:bg-slate-800
                hover:text-white
                focus:outline-none
                focus:ring-2
                focus:ring-indigo-400
                lg:hidden
            "
            aria-label="Close navigation"
        >
            <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M18 6 6 18" />
                <path d="m6 6 12 12" />
            </svg>
        </button>
    </div>

    {{-- ============================================================
        Navigation
    ============================================================ --}}
    <nav
        class="
            min-h-0 flex-1
            overflow-y-auto
            px-4 py-5
        "
    >
        {{-- Workspace --}}
        <div>
            <p
                class="
                    mb-2 px-3
                    text-[11px] font-semibold
                    uppercase tracking-[0.14em]
                    text-slate-500
                "
            >
                Workspace
            </p>

            <div class="space-y-1">
                {{-- Dashboard --}}
                <x-sidebar-link
                    :href="route('dashboard')"
                    :active="request()->routeIs('dashboard')"
                    label="Dashboard"
                >
                    <svg
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="3" y="3" width="7" height="7" rx="2" />
                        <rect x="14" y="3" width="7" height="7" rx="2" />
                        <rect x="3" y="14" width="7" height="7" rx="2" />
                        <rect x="14" y="14" width="7" height="7" rx="2" />
                    </svg>
                </x-sidebar-link>

                {{-- Projects --}}
                @if($canViewProjects)
                    <x-sidebar-link
                        :href="route('projects.index')"
                        :active="request()->routeIs('projects.*')"
                        label="Projects"
                    >
                        <svg
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H9l2 2h7.5A2.5 2.5 0 0 1 21 9.5v7A2.5 2.5 0 0 1 18.5 19h-13A2.5 2.5 0 0 1 3 16.5z" />
                        </svg>
                    </x-sidebar-link>
                @endif

                {{-- User Stories --}}
                @if($canViewUserStories)
                    <x-sidebar-link
                        :href="route('user-stories.index')"
                        :active="request()->routeIs('user-stories.*')"
                        label="User Stories"
                    >
                        <svg
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M9 6h11" />
                            <path d="M9 12h11" />
                            <path d="M9 18h11" />
                            <path d="M4 6h.01" />
                            <path d="M4 12h.01" />
                            <path d="M4 18h.01" />
                        </svg>
                    </x-sidebar-link>
                @endif
            </div>
        </div>

        {{-- Risk Management --}}
        @if($canViewRiskAssessments || $canViewRiskDashboard || $canGenerateReports)
            <div class="mt-7">
                <p
                    class="
                        mb-2 px-3
                        text-[11px] font-semibold
                        uppercase tracking-[0.14em]
                        text-slate-500
                    "
                >
                    Risk Management
                </p>

                <div class="space-y-1">
                    @if($canViewRiskAssessments)
                    <x-sidebar-link
                        :href="route('risk-assessments.index')"
                        :active="request()->routeIs('risk-assessments.*')"
                        label="Risk Assessments"
                    >
                        <svg
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M12 3 3.5 7.5v5c0 4.8 3.3 7.8 8.5 9.5 5.2-1.7 8.5-4.7 8.5-9.5v-5z" />
                            <path d="M12 8v5" />
                            <path d="M12 17h.01" />
                        </svg>
                    </x-sidebar-link>
                    @endif
                    @if($canViewRiskDashboard)
                        <x-sidebar-link :href="route('risk-dashboard.index')"
                            :active="request()->routeIs('risk-dashboard.*')"
                            label="Risk Dashboard">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7" rx="1" />
                                <rect x="14" y="3" width="7" height="7" rx="1" />
                                <rect x="3" y="14" width="7" height="7" rx="1" />
                                <rect x="14" y="14" width="7" height="7" rx="1" />
                            </svg>
                        </x-sidebar-link>
                    @endif
                    @if($canGenerateReports)
                        <x-sidebar-link :href="route('risk-reports.index')"
                            :active="request()->routeIs('risk-reports.*')"
                            label="Risk Reports">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 3h10l4 4v14H5z" /><path d="M15 3v5h4" /><path d="M8 12h8M8 16h8" />
                            </svg>
                        </x-sidebar-link>
                    @endif
                </div>
            </div>
        @endif

        {{-- Connections --}}
        @if($canViewIntegrations)
            <div class="mt-7">
                <p
                    class="
                        mb-2 px-3
                        text-[11px] font-semibold
                        uppercase tracking-[0.14em]
                        text-slate-500
                    "
                >
                    Connections
                </p>

                <div class="space-y-1">
                    <x-sidebar-link
                        :href="route('integrations.index')"
                        :active="request()->routeIs('integrations.*')"
                        label="Integrations"
                    >
                        <svg
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M8 12h8" />
                            <path d="m13 9 3 3-3 3" />
                            <path d="M16 5h2a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-2" />
                            <path d="M8 19H6a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3h2" />
                        </svg>
                    </x-sidebar-link>
                </div>
            </div>
        @endif

        {{-- Administration --}}
        @if($showAdministration)
            <div class="mt-7">
                <p
                    class="
                        mb-2 px-3
                        text-[11px] font-semibold
                        uppercase tracking-[0.14em]
                        text-slate-500
                    "
                >
                    Administration
                </p>

                <div class="space-y-1">
                    {{-- AI Configuration --}}
                    @if($canManageAiModels)
                        <x-sidebar-link
                            :href="route('admin.ai-model-configs.index')"
                            :active="request()->routeIs('admin.ai-model-configs.*')"
                            label="AI Configuration"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M12 3v3" />
                                <path d="M12 18v3" />
                                <path d="M3 12h3" />
                                <path d="M18 12h3" />
                                <path d="m5.6 5.6 2.1 2.1" />
                                <path d="m16.3 16.3 2.1 2.1" />
                                <path d="m18.4 5.6-2.1 2.1" />
                                <path d="m7.7 16.3-2.1 2.1" />
                                <circle cx="12" cy="12" r="4" />
                            </svg>
                        </x-sidebar-link>
                    @endif

                    {{-- Prompt Templates --}}
                    @if($canManagePromptTemplates)
                        <x-sidebar-link
                            :href="route('admin.prompt-templates.index')"
                            :active="request()->routeIs('admin.prompt-templates.*')"
                            label="Prompt Templates"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M6 3h9l3 3v15H6z" />
                                <path d="M14 3v4h4" />
                                <path d="M9 12h6" />
                                <path d="M9 16h6" />
                            </svg>
                        </x-sidebar-link>
                    @endif

                    {{-- Users --}}
                    @if($canViewUsers)
                        <x-sidebar-link
                            :href="route('admin.users.index')"
                            :active="request()->routeIs('admin.users.*')"
                            label="Users"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </x-sidebar-link>
                    @endif

                    {{-- Roles & Permissions --}}
                    @if($rolesPermissionsUrl)
                        <x-sidebar-link
                            :href="$rolesPermissionsUrl"
                            :active="
                                request()->routeIs('admin.roles.*')
                                || request()->routeIs('admin.permissions.*')
                            "
                            label="Roles & Permissions"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <rect x="4" y="10" width="16" height="11" rx="2" />
                                <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                                <path d="M12 14v3" />
                            </svg>
                        </x-sidebar-link>
                    @endif
                </div>
            </div>
        @endif
    </nav>

    {{-- ============================================================
        Sidebar Footer
    ============================================================ --}}
    @if(Route::has('profile.edit'))
        <div
            class="
                shrink-0 border-t
                border-slate-800/80
                p-4
            "
        >
            <x-sidebar-link
                :href="route('profile.edit')"
                :active="request()->routeIs('profile.*')"
                label="Profile"
            >
                <svg
                    class="h-5 w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
            </x-sidebar-link>
        </div>
    @endif
</aside>