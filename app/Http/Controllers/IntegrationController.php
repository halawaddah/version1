<?php

namespace App\Http\Controllers;

use App\Models\Integration;
use App\Services\IntegrationSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class IntegrationController extends Controller
{
    public function index(): View
    {
        $integrations = Integration::query()
            ->withCount([
                'projects',
                'userStories',
            ])
            ->orderBy('name')
            ->get();

        return view(
            'integrations.index',
            compact('integrations')
        );
    }

    public function sync(
        Integration $integration,
        IntegrationSyncService $syncService
    ): RedirectResponse {
        if (! $integration->is_active) {
            return back()->with(
                'error',
                'This integration is currently inactive.'
            );
        }

        try {
            $result = $syncService->sync($integration);

            return back()->with(
                'success',
                "{$integration->name} synchronized successfully. "
                ."{$result->projectsCount} projects and "
                ."{$result->userStoriesCount} user stories processed."
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                "Synchronization failed: {$exception->getMessage()}"
            );
        }
    }
}
