<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\UserStory;

class DashboardController extends Controller
{
    public function index()
    {
        $totalUserStories = UserStory::count();

        $projectsCount = Project::count();

        $latestStories = UserStory::with('project')
            ->orderByDesc('updated_at')
            ->take(20)
            ->get();

        return view('dashboard', compact(
            'totalUserStories',
            'projectsCount',
            'latestStories'
        ));
    }
}
