<?php

namespace App\Http\Controllers;

use App\Models\RiskFinding;
use App\Models\RiskMitigation;
use App\Models\UserStory;
use App\Services\RiskMitigationReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RiskMitigationReviewController extends Controller
{
    public function update(Request $request, UserStory $userStory, RiskFinding $riskFinding, RiskMitigation $riskMitigation, RiskMitigationReviewService $service): RedirectResponse
    {
        $this->ensureOwnership($userStory, $riskFinding, $riskMitigation);
        $data = $request->validate([
            'recommendation' => ['required', 'string', 'min:10', 'max:5000'],
            'rationale' => ['nullable', 'string', 'max:5000'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $service->update($riskMitigation, $request->user(), [
            'recommendation' => $data['recommendation'],
            'rationale' => $data['rationale'] ?? null,
            'reason' => $data['reason'],
        ]);

        return $this->back($userStory, $riskFinding, 'Recommendation revised; independent approval pending.');
    }

    public function approve(Request $request, UserStory $userStory, RiskFinding $riskFinding, RiskMitigation $riskMitigation, RiskMitigationReviewService $service): RedirectResponse
    {
        $this->ensureOwnership($userStory, $riskFinding, $riskMitigation);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $service->approve($riskMitigation, $request->user(), $data['reason']);

        return $this->back($userStory, $riskFinding, 'Recommendation approved.');
    }

    private function ensureOwnership(UserStory $story, RiskFinding $finding, RiskMitigation $mitigation): void
    {
        abort_unless($finding->riskAssessment()->where('user_story_id', $story->id)->exists(), 404);
        abort_unless($mitigation->risk_finding_id === $finding->id, 404);
    }

    private function back(UserStory $story, RiskFinding $finding, string $message): RedirectResponse
    {
        return redirect()->route('user-stories.show', [
            'userStory' => $story,
            'assessment' => $finding->risk_assessment_id,
        ])->with('success', $message);
    }
}
