<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessRiskAssessment;
use App\Models\AiModelConfig;
use App\Models\Project;
use App\Models\PromptTemplate;
use App\Models\RiskAssessment;
use App\Models\UserStory;
use App\Services\AI\RiskAssessmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class RiskAssessmentController extends Controller
{
    /**
     * Display filterable Risk Assessment history.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'project' => ['nullable', 'integer', 'exists:projects,id'],
            'status' => ['nullable', Rule::in(['completed', 'failed', 'processing'])],
            'ai_model' => ['nullable', 'integer', 'exists:ai_model_configs,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $assessments = RiskAssessment::query()
            ->with(['userStory.project','creator', 'aiModelConfig',])
            ->when(filled($filters['search'] ?? null), function ($query) use ($filters) {
                $search = trim($filters['search']);
                $query->whereHas('userStory', function ($storyQuery) use ($search) {
                    $storyQuery->where('subject', 'like', "%{$search}%");
                });
            })
            ->when(filled($filters['project'] ?? null), function ($query) use ($filters) {
                $query->whereHas('userStory', fn ($storyQuery) =>
                    $storyQuery->where('project_id', $filters['project'])
                );
            })
            ->when(filled($filters['status'] ?? null), fn ($query) =>
                $query->where('status', $filters['status'])
            )
            ->when(filled($filters['ai_model'] ?? null), fn ($query) =>
                $query->where('ai_model_config_id', $filters['ai_model'])
            )
            ->when(filled($filters['date_from'] ?? null), fn ($query) =>
                $query->whereDate('created_at', '>=', $filters['date_from'])
            )
            ->when(filled($filters['date_to'] ?? null), fn ($query) =>
                $query->whereDate('created_at', '<=', $filters['date_to'])
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $projects = Project::query()->orderBy('name')->get(['id', 'name']);
        $aiModels = AiModelConfig::query()->orderBy('name')->get(['id', 'name', 'model']);

        return view('risk-assessments.index', compact(
            'assessments', 'projects', 'aiModels', 'filters'
        ));
    }

    /**
     * Queue an AI risk assessment using the selected active model.
     *
     * The HTTP request creates a pending assessment and dispatches
     * a background job. AI analysis runs separately in the worker.
     */
    public function store(
        Request $request,
        UserStory $userStory,
        RiskAssessmentService $riskAssessmentService
    ): RedirectResponse {
        $validated = $request->validate([
            'ai_model_config_id' => [
                'required', 'integer',
                Rule::exists('ai_model_configs', 'id')->where('is_active', true),
            ],
            'prompt_template_id' => [
                'required', 'integer',
                Rule::exists('prompt_templates', 'id')->where('is_active', true),
            ],
        ]);

        // A selected template must contain at least one version.
        $template = PromptTemplate::query()
            ->with('latestVersion')
            ->findOrFail((int) $validated['prompt_template_id']);

        if (! $template->latestVersion) {
            return back()->withErrors([
                'prompt_template_id' => 'The selected prompt template has no versions.',
            ])->withInput();
        }

        $assessment = null;

        try {
            // Create the assessment without executing AI.
            // This locks the selected model and prompt version.
            $assessment = $riskAssessmentService->createPendingAssessment(
                $userStory,
                auth()->id(),
                (int) $validated['ai_model_config_id'],
                (int) $validated['prompt_template_id']
            );

            // Queue the existing assessment for background processing.
            ProcessRiskAssessment::dispatch($assessment->id);

            return redirect()
                ->route('user-stories.show', $userStory)
                ->with(
                    'success',
                    "Risk assessment #{$assessment->id} queued for processing."
                );
        } catch (Throwable $exception) {
            report($exception);

            // Avoid leaving a permanently pending assessment
            // if the job could not be dispatched.
            if ($assessment !== null) {
                try {
                    RiskAssessment::query()
                        ->whereKey($assessment->id)
                        ->where('status', 'processing')
                        ->update(['status' => 'failed']);
                } catch (Throwable $statusException) {
                    report($statusException);
                }
            }

            return redirect()
                ->route('user-stories.show', $userStory)
                ->with(
                    'error',
                    'Risk assessment could not be completed. Please verify the AI configuration and try again.'
                );
        }
    }
}
