<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $projects = Project::query()
            ->with('integration')
            ->withCount('userStories')
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($query) use ($request) {
                    $search = $request->string('search')->toString();

                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                })
            )
            ->when(
                $request->filled('integration'),
                fn ($query) => $query->where(
                    'integration_id',
                    $request->integer('integration')
                )
            )
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $integrations = Integration::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('projects.index', compact(
            'projects',
            'integrations'
        ));
    }

    public function show(Project $project): View
    {
        $project->load([
            'integration',
            'userStories' => fn ($query) => $query
                ->latest('updated_at'),
        ]);

        return view('projects.show', compact('project'));
    }
}
