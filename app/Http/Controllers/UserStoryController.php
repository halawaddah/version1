<?php

namespace App\Http\Controllers;

use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Project;
use App\Models\PromptTemplate;
use App\Models\RiskAssessment;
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

    public function show(Request $request, UserStory $userStory): View
    {
        $userStory->load([
            'project',
            'integration',
            'riskAssessments.creator',
            'riskAssessments.aiModelConfig',
            'riskAssessments.promptTemplateVersion.promptTemplate',
            'latestRiskAssessment.findings.audits.actor',
            'latestRiskAssessment.findings.mitigations.audits.actor',
            'latestRiskAssessment.findings.mitigations.execution.audits.actor',
            'latestRiskAssessment.findings.reviewer',
            'latestRiskAssessment.dimensionResults',
            'latestRiskAssessment.creator',
            'latestRiskAssessment.aiModelConfig',
            'latestRiskAssessment.promptTemplateVersion.promptTemplate',
        ]);

        $latestAssessment = $userStory->latestRiskAssessment;

        $assessmentHistory = $userStory->riskAssessments->sortByDesc('created_at');

        // Only allow viewing an assessment belonging to this User Story.
        $selectedAssessmentId = $request->query('assessment');
        $displayAssessment = $latestAssessment;

        if ($selectedAssessmentId !== null) {
            abort_unless(
                ctype_digit((string) $selectedAssessmentId) && (int) $selectedAssessmentId > 0,
                404
            );

            $displayAssessment = RiskAssessment::query()
                ->where('user_story_id', $userStory->id)
                ->with(['findings.audits.actor', 'findings.mitigations.audits.actor', 'findings.mitigations.execution.audits.actor', 'findings.reviewer', 'dimensionResults', 'creator', 'aiModelConfig', 'promptTemplateVersion.promptTemplate'])
                ->findOrFail((int) $selectedAssessmentId);
        }

        $isHistoricalView = $displayAssessment && $latestAssessment
            && $displayAssessment->id !== $latestAssessment->id;

        $dimensionLabels = [
            'technical_complexity' => 'Technical Complexity',
            'requirement_clarity' => 'Requirement Clarity',
            'dependency_risk' => 'Dependency Risk',
            'security_risk' => 'Security Risk',
            'performance_risk' => 'Performance Risk',
            'business_impact' => 'Business Impact',
        ];

        $dimensionResults = $displayAssessment
            ? $displayAssessment->dimensionResults->keyBy('dimension')
            : collect();

        // Expose only display data; never send API keys to the view.
        $aiModels = AiModelConfig::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'provider', 'model', 'is_active']);

        $promptTemplates = PromptTemplate::query()
            ->with('latestVersion')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('user-stories.show', compact(
            'userStory',
            'latestAssessment',
            'displayAssessment',
            'isHistoricalView',
            'assessmentHistory',
            'dimensionLabels',
            'dimensionResults',
            'aiModels',
            'promptTemplates'
        ));
    }
}
