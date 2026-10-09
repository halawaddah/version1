<x-app-layout>



    <x-slot name="header">

        <div>

            <h1 class="text-2xl font-bold text-slate-900">

                Users Control Panel

            </h1>



            <p class="mt-1 text-sm text-slate-500">

                Manage and monitor system users, roles, and account status.

            </p>

        </div>

    </x-slot>





    <div class="py-8">

        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">





            {{-- ========================================================= --}}

            {{-- Messages                                                  --}}

            {{-- ========================================================= --}}



            @if(session('success'))



                <div

                    class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-700"

                >

                    {{ session('success') }}

                </div>



            @endif





            @if(session('error'))



                <div

                    class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-700"

                >

                    {{ session('error') }}

                </div>



            @endif





            {{-- ========================================================= --}}

            {{-- Filter                                                    --}}

            {{-- ========================================================= --}}



            <form

                method="GET"

                action="{{ route('admin.users.index') }}"

                class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"

            >



                <div class="grid gap-4 md:grid-cols-4">





                    {{-- Column --}}

                    <div>



                        <label

                            for="column"

                            class="mb-2 block text-sm font-semibold text-slate-700"

                        >

                            Column

                        </label>



                        <select

                            id="column"

                            name="column"

                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"

                        >



                            <option value="">

                                Select Column

                            </option>



                            @foreach ($columns as $column)



                                <option

                                    value="{{ $column }}"

                                    @selected(request('column') === $column)

                                >

                                    {{ ucfirst($column) }}

                                </option>



                            @endforeach



                        </select>



                    </div>





                    {{-- Comparison --}}

                    <div>



                        <label

                            for="operator"

                            class="mb-2 block text-sm font-semibold text-slate-700"

                        >

                            Comparison

                        </label>



                        <select

                            id="operator"

                            name="operator"

                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"

                        >



                            <option value="">

                                Select Operator

                            </option>



                            @foreach ($operators as $operator)



                                <option

                                    value="{{ $operator }}"

                                    @selected(request('operator') === $operator)

                                >

                                    {{ ucwords(str_replace('_', ' ', $operator)) }}

                                </option>



                            @endforeach



                        </select>



                    </div>





                    {{-- Search Value --}}

                    <div>



                        <label

                            for="value"

                            class="mb-2 block text-sm font-semibold text-slate-700"

                        >

                            Search Value

                        </label>



                        <input

                            id="value"

                            name="value"

                            type="text"

                            value="{{ request('value') }}"

                            placeholder="Enter value..."

                            class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500"

                        >



                    </div>





                    {{-- Filter Actions --}}

                    <div class="flex items-end gap-2">



                        <button

                            type="submit"

                            class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"

                        >

                            Filter

                        </button>



                        <a

                            href="{{ route('admin.users.index') }}"

                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"

                        >

                            Reset

                        </a>



                    </div>



                </div>



            </form>





            {{-- ========================================================= --}}

            {{-- Users                                                     --}}

            {{-- ========================================================= --}}



            <div

                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"

            >





                {{-- Header --}}

                <div

                    class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between"

                >



                    <div>



                        <h2 class="font-bold text-slate-900">

                            Registered Users

                        </h2>



                        <p class="mt-1 text-sm text-slate-500">

                            {{ $users->total() }} users

                        </p>



                    </div>





                    {{-- Add User --}}

                    @if(auth()->user()->hasPermission('users.create'))



                        <a

                            href="{{ route('admin.users.create') }}"

                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"

                        >

                            <span class="text-lg leading-none">

                                +

                            </span>



                            Add User

                        </a>



                    @endif



                </div>





                {{-- ===================================================== --}}

                {{-- Users Table                                           --}}

                {{-- ===================================================== --}}



                <div class="overflow-x-auto">



                    <table class="min-w-full divide-y divide-slate-200">





                        {{-- Table Head --}}

                        <thead class="bg-slate-50">



                            <tr>



                                <th

                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"

                                >

                                    Username

                                </th>



                                <th

                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"

                                >

                                    Email

                                </th>



                                <th

                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"

                                >

                                    Role

                                </th>



                                <th

                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500"

                                >

                                    Status

                                </th>



                                <th

                                    class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500"

                                >

                                    Actions

                                </th>



                            </tr>



                        </thead>





                        {{-- Table Body --}}

                        <tbody class="divide-y divide-slate-100">



                            @forelse ($users as $user)



                                <tr class="transition hover:bg-slate-50">





                                    {{-- ================================================= --}}

                                    {{-- Username                                           --}}

                                    {{-- ================================================= --}}



                                    <td class="whitespace-nowrap px-6 py-4">



                                        <div class="flex items-center gap-3">





                                            {{-- Avatar --}}

                                            <div

                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700"

                                            >

                                                {{ strtoupper(substr($user->name ?? $user->username ?? 'U', 0, 1)) }}

                                            </div>





                                            {{-- User Details --}}

                                            <div>



                                                <div class="font-semibold text-slate-900">



                                                    {{ $user->username ?? 'Not assigned' }}



                                                    @if(auth()->id() === $user->id)



                                                        <span

                                                            class="ml-2 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold uppercase text-blue-700"

                                                        >

                                                            You

                                                        </span>



                                                    @endif



                                                </div>



                                                <div class="mt-0.5 text-xs text-slate-500">

                                                    {{ $user->name }}

                                                </div>



                                            </div>



                                        </div>



                                    </td>





                                    {{-- ================================================= --}}

                                    {{-- Email                                              --}}

                                    {{-- ================================================= --}}



                                    <td

                                        class="whitespace-nowrap px-6 py-4 text-sm text-slate-600"

                                    >

                                        {{ $user->email }}

                                    </td>





                                    {{-- ================================================= --}}

                                    {{-- Role                                               --}}

                                    {{-- ================================================= --}}



                                    <td class="whitespace-nowrap px-6 py-4">



                                        @if($user->role === 'admin')



                                            <span

                                                class="inline-flex rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700"

                                            >

                                                Administrator

                                            </span>



                                        @elseif($user->role === 'scrum-master')



                                            <span

                                                class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"

                                            >

                                                Scrum Master

                                            </span>



                                        @elseif($user->role === 'product-owner')



                                            <span

                                                class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700"

                                            >

                                                Product Owner

                                            </span>



                                        @elseif($user->role === 'developer')



                                            <span

                                                class="inline-flex rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700"

                                            >

                                                Developer

                                            </span>



                                        @else



                                            <span

                                                class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"

                                            >

                                                User

                                            </span>



                                        @endif



                                    </td>





                                    {{-- ================================================= --}}

                                    {{-- Status                                             --}}

                                    {{-- ================================================= --}}



                                    <td class="whitespace-nowrap px-6 py-4">



                                        @if ($user->status === 'active')



                                            <span

                                                class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"

                                            >

                                                <span

                                                    class="h-2 w-2 rounded-full bg-emerald-500"

                                                ></span>



                                                Active

                                            </span>



                                        @else



                                            <span

                                                class="inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700"

                                            >

                                                <span

                                                    class="h-2 w-2 rounded-full bg-red-500"

                                                ></span>



                                                Inactive

                                            </span>



                                        @endif



                                    </td>





                                    {{-- ================================================= --}}

                                    {{-- Actions                                            --}}

                                    {{-- ================================================= --}}



                                    <td

                                        class="whitespace-nowrap px-6 py-4 text-right"

                                    >



                                        <div

                                            class="flex items-center justify-end gap-2"

                                        >





                                            {{-- Edit --}}

                                            @if(auth()->user()->hasPermission('users.edit'))



                                                <a

                                                    href="{{ route('admin.users.edit', $user) }}"

                                                    class="inline-flex items-center justify-center rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"

                                                >

                                                    Edit

                                                </a>



                                            @endif





                                            {{-- Activate / Deactivate --}}
                                            @if(auth()->user()->hasPermission('users.edit'))

                                                @if(auth()->id() !== $user->id)

                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.users.toggle-status', $user) }}"
                                                        onsubmit="return confirm('{{ $user->status === 'active'
                                                            ? 'Are you sure you want to deactivate this user?'
                                                            : 'Are you sure you want to activate this user?' }}');"
                                                    >

                                                        @csrf
                                                        @method('PATCH')

                                                        @if($user->status === 'active')

                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center justify-center rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                                                            >
                                                                Deactivate
                                                            </button>

                                                        @else

                                                            <button
                                                                type="submit"
                                                                class="inline-flex items-center justify-center rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                                                            >
                                                                Activate
                                                            </button>

                                                        @endif

                                                    </form>

                                                @else

                                                    <span
                                                        class="inline-flex cursor-not-allowed items-center justify-center rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400"
                                                        title="You cannot change your own account status."
                                                    >
                                                        Current User
                                                    </span>

                                                @endif

                                            @endif


                                            {{-- No Actions --}}

                                            @if(! auth()->user()->hasPermission('users.edit'))



                                                <span

                                                    class="text-xs font-medium text-slate-400"

                                                >

                                                    No actions

                                                </span>



                                            @endif



                                        </div>



                                    </td>



                                </tr>





                            @empty



                                {{-- ===================================================== --}}

                                {{-- Empty State                                           --}}

                                {{-- ===================================================== --}}



                                <tr>



                                    <td

                                        colspan="5"

                                        class="px-6 py-14 text-center"

                                    >



                                        <div

                                            class="mx-auto flex max-w-sm flex-col items-center"

                                        >



                                            <div

                                                class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400"

                                            >

                                                👥

                                            </div>



                                            <h3

                                                class="font-semibold text-slate-900"

                                            >

                                                No users found

                                            </h3>



                                            <p

                                                class="mt-1 text-sm text-slate-500"

                                            >

                                                Try changing your filter or create a new user.

                                            </p>





                                            @if(auth()->user()->hasPermission('users.create'))



                                                <a

                                                    href="{{ route('admin.users.create') }}"

                                                    class="mt-5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"

                                                >

                                                    + Add User

                                                </a>



                                            @endif



                                        </div>



                                    </td>



                                </tr>



                            @endforelse



                        </tbody>



                    </table>



                </div>



            </div>





            {{-- ========================================================= --}}

            {{-- Pagination                                                --}}

            {{-- ========================================================= --}}



            @if ($users->hasPages())



                <div class="mt-6">

                    {{ $users->links() }}

                </div>



            @endif



        </div>

    </div>



</x-app-layout>