<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\RiskFinding;
use App\Services\RiskScoringService;
use App\Services\UserStoryRiskPriorityService;
use Illuminate\Http\Request;

class RiskDashboardController extends Controller
{
    public function index(Request $request, RiskScoringService $scoring, UserStoryRiskPriorityService $priorities)
    {
        $filters = $request->validate([
            'project' => ['nullable', 'integer', 'exists:projects,id'],
            'severity' => ['nullable', 'in:Low,Medium,High,Critical,Unscored'],
            'review_status' => ['nullable', 'in:pending,approved'],
            'matrix_probability' => ['nullable', 'integer', 'between:1,5', 'required_with:matrix_impact'],
            'matrix_impact' => ['nullable', 'integer', 'between:1,5', 'required_with:matrix_probability'],
        ]);

        // One historical snapshot per story: the latest COMPLETED assessment.
        // Using assessment IDs prevents double-counting earlier prompt versions.
        $latestCompleted = RiskAssessment::query()
            ->selectRaw('MAX(id)')
            ->where('status', 'completed')
            ->groupBy('user_story_id');

        $query = RiskFinding::query()
            ->whereIn('risk_assessment_id', $latestCompleted)
            ->with(['riskAssessment.userStory.project']);

        if (isset($filters['project'])) {
            $query->whereHas('riskAssessment.userStory', fn ($q) =>
                $q->where('project_id', $filters['project'])
            );
        }

        // Compute story priorities from ALL current findings in project scope,
        // before display filters can hide individual risk findings.
        $storyPriorities = $priorities->summarize((clone $query)->lazy(500), $scoring);

        $matrix = array_fill(1, 5, array_fill(1, 5, 0));
        $severityCounts = array_fill_keys(['Low', 'Medium', 'High', 'Critical', 'Unscored'], 0);
        $reviewCounts = ['pending' => 0, 'approved' => 0];
        $rows = collect();
        $selectedMatrixCell = isset($filters['matrix_probability'], $filters['matrix_impact'])
            ? ['probability' => (int) $filters['matrix_probability'], 'impact' => (int) $filters['matrix_impact']]
            : null;
        $selectedCellFindings = collect();

        // Fetch in chunks to avoid loading the entire assessment history.
        foreach ($query->lazy(500) as $finding) {
            $probability = $finding->probability;
            $impact = $finding->impact;
            $valid = $probability !== null && $impact !== null
                && $probability >= 1 && $probability <= 5
                && $impact >= 1 && $impact <= 5
                && $finding->risk_score === $probability * $impact;

            $severity = $valid
                ? $scoring->classifySeverity($probability * $impact)
                : 'Unscored';

            if (isset($filters['severity']) && $filters['severity'] !== $severity) {
                continue;
            }
            if (isset($filters['review_status']) && $filters['review_status'] !== $finding->review_status) {
                continue;
            }

            $severityCounts[$severity]++;
            if (isset($reviewCounts[$finding->review_status])) {
                $reviewCounts[$finding->review_status]++;
            }
            if ($valid) {
                $matrix[$probability][$impact]++;
            }

            $row = [
                'id' => $finding->id,
                'type' => $finding->type,
                'description' => $finding->description,
                'story' => $finding->riskAssessment->userStory,
                'project' => $finding->riskAssessment->userStory?->project,
                'probability' => $valid ? $probability : null,
                'impact' => $valid ? $impact : null,
                'score' => $valid ? $finding->risk_score : null,
                'severity' => $severity,
                'review_status' => $finding->review_status,
                'story_priority' => $storyPriorities[$finding->riskAssessment->user_story_id] ?? null,
            ];
            $rows->push($row);

            // Drill-down is based on precisely the same filtered findings as the matrix.
            // Keep this independent of the first-100 general table limit.
            if ($selectedMatrixCell !== null && $valid
                && (int) $probability === $selectedMatrixCell['probability']
                && (int) $impact === $selectedMatrixCell['impact']) {
                $selectedCellFindings->push($row);
            }
        }

        return view('risk-dashboard.index', [
            'filters' => $filters,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
            'matrix' => $matrix,
            'storyPriorities' => collect($storyPriorities)->sortByDesc(fn ($item) => $item['score'] ?? -1)->values(),
            'selectedMatrixCell' => $selectedMatrixCell,
            'selectedCellFindings' => $selectedCellFindings,
            'severityCounts' => $severityCounts,
            'reviewCounts' => $reviewCounts,
            'totalFindings' => $rows->count(),
            'findings' => $rows->take(100),
            'resultsLimited' => $rows->count() > 100,
        ]);
    }
}
