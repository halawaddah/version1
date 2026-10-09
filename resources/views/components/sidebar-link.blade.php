@props([
    'href',
    'active' => false,
    'label',
])

<a
    href="{{ $href }}"
    @click="if (window.innerWidth < 1024) sidebarOpen = false"
    @class([
        'group relative flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5',
        'text-sm font-medium transition duration-200',
        'focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2 focus:ring-offset-slate-950',

        'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-950/20'
            => $active,

        'text-slate-300 hover:bg-white/[0.07] hover:text-white'
            => ! $active,
    ])
    @if($active)
        aria-current="page"
    @endif
>
    {{-- Icon --}}
    <span
        @class([
            'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition duration-200',

            'bg-white/15 text-white'
                => $active,

            'text-slate-400 group-hover:bg-white/[0.06] group-hover:text-indigo-300'
                => ! $active,
        ])
        aria-hidden="true"
    >
        {{ $slot }}
    </span>

    {{-- Label --}}
    <span class="min-w-0 flex-1 truncate">
        {{ $label }}
    </span>

    {{-- Active Indicator --}}
    @if($active)
        <span
            class="h-1.5 w-1.5 shrink-0 rounded-full bg-white shadow-sm"
            aria-hidden="true"
        ></span>
    @endif
</a>