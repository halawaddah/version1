<?php

namespace App\Http\Controllers;

use App\Models\RiskFinding;
use App\Models\UserStory;
use App\Services\RiskFindingReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RiskFindingReviewController extends Controller
{
    public function update(Request $request, UserStory $userStory, RiskFinding $riskFinding, RiskFindingReviewService $service): RedirectResponse
    {
        $this->ensureOwnership($userStory, $riskFinding);
        $data = $request->validate([
            'probability' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'scoring_evidence' => ['required', 'string', 'min:10', 'max:5000'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $service->update($riskFinding, $request->user(), [
            'probability' => (int) $data['probability'],
            'impact' => (int) $data['impact'],
            'scoring_evidence' => $data['scoring_evidence'],
            'reason' => $data['reason'],
        ]);

        return redirect()->route('user-stories.show', ['userStory' => $userStory, 'assessment' => $riskFinding->risk_assessment_id])
            ->with('success', 'Risk scores updated; approval is pending.');
    }

    public function approve(Request $request, UserStory $userStory, RiskFinding $riskFinding, RiskFindingReviewService $service): RedirectResponse
    {
        $this->ensureOwnership($userStory, $riskFinding);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $service->approve($riskFinding, $request->user(), $data['reason']);

        return redirect()->route('user-stories.show', ['userStory' => $userStory, 'assessment' => $riskFinding->risk_assessment_id])
            ->with('success', 'Risk finding approved.');
    }

    private function ensureOwnership(UserStory $story, RiskFinding $finding): void
    {
        abort_unless($finding->riskAssessment()->where('user_story_id', $story->id)->exists(), 404);
    }
}
