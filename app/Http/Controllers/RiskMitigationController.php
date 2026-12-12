<?php

namespace App\Http\Controllers;

use App\Models\RiskFinding;
use App\Models\UserStory;
use App\Services\AI\RiskMitigationGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class RiskMitigationController extends Controller
{
    public function store(
        Request $request,
        UserStory $userStory,
        RiskFinding $riskFinding,
        RiskMitigationGenerationService $service
    ): RedirectResponse {
        // Route model binding alone does not establish the story/finding relationship.
        abort_unless(
            $riskFinding->riskAssessment()->where('user_story_id', $userStory->id)->exists(),
            404
        );

        $returnToAssessment = [
            'userStory' => $userStory,
            'assessment' => $riskFinding->risk_assessment_id,
        ];

        try {
            $service->generate($riskFinding, $request->user()->id);
        } catch (RuntimeException $exception) {
            // Expected domain problems: inactive model, duplicate generation,
            // incomplete assessment or invalid model recommendations.
            return redirect()->route('user-stories.show', $returnToAssessment)
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('user-stories.show', $returnToAssessment)
                ->with('error', 'Unable to generate mitigation recommendations. Please try again.');
        }

        return redirect()->route('user-stories.show', $returnToAssessment)
            ->with('success', 'Mitigation recommendations generated as drafts for human review.');
    }
}
