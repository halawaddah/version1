<?php

namespace App\Http\Controllers;

use App\Models\RiskAssessment;
use App\Models\UserStory;
use App\Services\AI\RiskAssessmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Throwable;

class RiskAssessmentController extends Controller
{
    /**
     * Display Risk Assessment history.
     */
    public function index(): View
    {
        $assessments = RiskAssessment::query()
            ->with([
                'userStory.project',
                'creator',
            ])
            ->latest()
            ->paginate(15);

        return view(
            'risk-assessments.index',
            compact('assessments')
        );
    }

    /**
     * Run an AI risk assessment for the selected User Story.
     */
    public function store(
        UserStory $userStory,
        RiskAssessmentService $riskAssessmentService
    ): RedirectResponse {
        try {
            $assessment = $riskAssessmentService->analyze(
                $userStory,
                auth()->id()
            );

            return redirect()
                ->route('user-stories.show', $userStory)
                ->with(
                    'success',
                    "Risk assessment #{$assessment->id} completed successfully."
                );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('user-stories.show', $userStory)
                ->with(
                    'error',
                    'Risk assessment could not be completed. Please verify the AI configuration and try again.'
                );
        }
    }
}
