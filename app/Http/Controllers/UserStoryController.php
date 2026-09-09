<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use App\Models\Project;
use App\Models\UserStory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserStoryController extends Controller
{
    public function index(Request $request): View
    {
        $stories = UserStory::query()
            ->with([
                'project',
                'integration',
            ])
            ->when(
                $request->filled('search'),
                function ($query) use ($request) {
                    $search = $request->string('search')->toString();

                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('subject', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('external_ref', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $request->filled('integration'),
                fn ($query) => $query->where(
                    'integration_id',
                    $request->integer('integration')
                )
            )
            ->when(
                $request->filled('project'),
                fn ($query) => $query->where(
                    'project_id',
                    $request->integer('project')
                )
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where(
                    'status',
                    $request->string('status')->toString()
                )
            )
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $integrations = Integration::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $projects = Project::query()
            ->orderBy('name')
            ->get();

        $statuses = UserStory::query()
            ->whereNotNull('status')
            ->where('status', '!=', '')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        return view('user-stories.index', compact(
            'stories',
            'integrations',
            'projects',
            'statuses'
        ));
    }

    public function show(UserStory $userStory): View
    {
        $userStory->load([
            'project',
            'integration',
        ]);

        return view(
            'user-stories.show',
            compact('userStory')
        );
    }
}
