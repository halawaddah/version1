<button
    {{ $attributes->merge([
        'type' => 'submit',
        'class' => '
            inline-flex
            items-center
            justify-center
            gap-2
            rounded-xl
            border
            border-transparent
            bg-gradient-to-r
            from-indigo-600
            to-violet-600
            px-4
            py-2.5
            text-sm
            font-semibold
            text-white
            shadow-sm
            shadow-indigo-900/10
            transition
            duration-200
            hover:from-indigo-700
            hover:to-violet-700
            hover:shadow-md
            focus:outline-none
            focus:ring-4
            focus:ring-indigo-500/20
            active:scale-[0.98]
            disabled:cursor-not-allowed
            disabled:opacity-60
        ',
    ]) }}
>
    {{ $slot }}
</button>