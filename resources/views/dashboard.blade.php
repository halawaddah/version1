<x-app-layout>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            
<!-- Statistics -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">

    <!-- Total Projects -->
    <a
        href="{{ route('projects.index') }}"
        class="block bg-white overflow-hidden shadow-sm sm:rounded-lg
               border border-transparent
               transition-all duration-200
               hover:shadow-md hover:border-indigo-300
               focus:outline-none focus:ring-2 focus:ring-indigo-500"
    >
        <div class="p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm text-gray-500">
                    Total Projects
                </p>

                <span class="text-gray-400">
                    &rarr;
                </span>
            </div>

            <p class="text-3xl font-bold text-gray-900 mt-2">
                {{ $projectsCount }}
            </p>
        </div>
    </a>

    <!-- Total User Stories -->
    <a
        href="{{ route('user-stories.index') }}"
        class="block bg-white overflow-hidden shadow-sm sm:rounded-lg
               border border-transparent
               transition-all duration-200
               hover:shadow-md hover:border-indigo-300
               focus:outline-none focus:ring-2 focus:ring-indigo-500"
    >
        <div class="p-6">
            <div class="flex items-center justify-between">
                <p class="text-sm text-gray-500">
                    Total User Stories
                </p>

                <span class="text-gray-400">
                    &rarr;
                </span>
            </div>

            <p class="text-3xl font-bold text-gray-900 mt-2">
                {{ $totalUserStories }}
            </p>
        </div>
    </a>

</div>


            <!-- User Stories Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <h3 class="text-lg font-semibold mb-5">
                        Latest User Stories from Taiga
                    </h3>

                    @if($latestStories->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Project
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Ref
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            User Story
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Status
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            Last Updated
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($latestStories as $story)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                {{ $story->project?->name ?? 'Unknown Project' }}
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @php
                                                    $reference = $story->external_ref ?: $story->taiga_ref;
                                                    $referenceUrl = $story->external_url ?: $story->taiga_url;
                                                @endphp

                                                @if(filled($reference))
                                                    @if(filled($referenceUrl))
                                                        <a
                                                            href="{{ $referenceUrl }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="text-indigo-600 hover:text-indigo-900"
                                                        >
                                                            #{{ ltrim((string) $reference, '#') }}
                                                        </a>
                                                    @else
                                                        #{{ ltrim((string) $reference, '#') }}
                                                    @endif
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4">
                                                <a
                                                    href="{{ route('user-stories.show', $story) }}"
                                                    class="text-indigo-600 hover:text-indigo-900 font-medium"
                                                >
                                                    {{ $story->subject }}
                                                </a>
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-sm rounded-full bg-gray-100 text-gray-700">
                                                    {{ $story->status ?? 'Unknown' }}
                                                </span>
                                            </td>

                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $story->updated_at?->format('Y-m-d H:i') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-gray-500 py-10">
                            No User Stories have been synchronized from Taiga yet.
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
