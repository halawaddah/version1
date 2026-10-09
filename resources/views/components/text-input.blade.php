@props(['disabled' => false])

<input
    @disabled($disabled)
    {{ $attributes->merge([
        'class' => '
            rounded-xl
            border-slate-300
            bg-white
            px-3.5
            py-2.5
            text-sm
            text-slate-900
            shadow-sm
            transition
            duration-200
            placeholder:text-slate-400
            hover:border-slate-400
            focus:border-indigo-500
            focus:outline-none
            focus:ring-4
            focus:ring-indigo-500/10
            disabled:cursor-not-allowed
            disabled:border-slate-200
            disabled:bg-slate-100
            disabled:text-slate-500
        ',
    ]) }}
>