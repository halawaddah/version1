@props(['href', 'label'])

<a
    href="{{ $href }}"
    aria-label="Back to {{ $label }}"
    class="
        inline-flex items-center gap-2 rounded-md py-1
        text-sm font-semibold text-indigo-600 transition
        hover:text-indigo-800
        focus-visible:outline-none focus-visible:ring-2
        focus-visible:ring-indigo-500 focus-visible:ring-offset-2
    "
>
    <svg
        class="h-4 w-4 shrink-0"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        aria-hidden="true"
    >
        <path d="M19 12H5m7 7-7-7 7-7" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <span>{{ $label }}</span>
</a>
