<?php

namespace App\Http\Controllers;

use App\Models\RiskFinding;
use App\Models\RiskMitigation;
use App\Models\UserStory;
use App\Services\RiskMitigationExecutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RiskMitigationExecutionController extends Controller
{
    public function activate(Request $request, UserStory $userStory, RiskFinding $riskFinding,
        RiskMitigation $riskMitigation, RiskMitigationExecutionService $service): RedirectResponse
    {
        $this->ensureOwnership($userStory, $riskFinding, $riskMitigation);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $service->activate($riskMitigation, $request->user(), $data['reason']);
        return $this->back($userStory, $riskFinding, 'Mitigation execution tracking activated.');
    }

    public function update(Request $request, UserStory $userStory, RiskFinding $riskFinding,
        RiskMitigation $riskMitigation, RiskMitigationExecutionService $service): RedirectResponse
    {
        $this->ensureOwnership($userStory, $riskFinding, $riskMitigation);
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(RiskMitigationExecutionService::STATUSES)],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $service->changeStatus($riskMitigation, $request->user(), $data['status'], $data['reason']);
        return $this->back($userStory, $riskFinding, 'Mitigation execution status updated.');
    }

    private function ensureOwnership(UserStory $story, RiskFinding $finding, RiskMitigation $mitigation): void
    {
        abort_unless($finding->riskAssessment()->where('user_story_id', $story->id)->exists(), 404);
        abort_unless($mitigation->risk_finding_id === $finding->id, 404);
    }

    private function back(UserStory $story, RiskFinding $finding, string $message): RedirectResponse
    {
        return redirect()->route('user-stories.show', [
            'userStory' => $story, 'assessment' => $finding->risk_assessment_id,
        ])->with('success', $message);
    }
}
