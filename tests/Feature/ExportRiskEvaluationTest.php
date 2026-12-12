<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Project;
use App\Models\PromptTemplate;
use App\Models\PromptTemplateVersion;
use App\Models\RiskAssessment;
use App\Models\UserStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExportRiskEvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_reads_completed_assessments_without_changing_database(): void
    {
        $integration = Integration::create(['name' => 'Demo', 'provider' => 'taiga']);
        $project = Project::create(['integration_id' => $integration->id, 'name' => 'Demo project']);
        $story = UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => '123',
            'subject' => 'Secure Login',
            'description' => 'As a user, I want to log in.',
        ]);
        $model = AiModelConfig::create([
            'name' => 'Test Model', 'provider' => 'gemini', 'model' => 'test-model', 'is_active' => true,
        ]);
        $template = PromptTemplate::create([
            'name' => 'Risk', 'slug' => 'user-story-risk-analysis', 'is_active' => true,
        ]);
        $version = PromptTemplateVersion::create([
            'prompt_template_id' => $template->id, 'version' => 5, 'content' => 'Test',
        ]);
        $rawRisk = [
            'type' => 'Requirement Gap',
            'description' => 'Acceptance criteria are incomplete.',
            'technical_details' => null,
            'probability' => 3,
            'impact' => 4,
            'scoring_evidence' => 'There are no acceptance criteria.',
        ];
        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id, 'ai_model_config_id' => $model->id,
            'prompt_template_version_id' => $version->id, 'prompt_version' => 5,
            'status' => 'completed', 'raw_response' => ['identified_risks' => [$rawRisk]],
        ]);
        $finding = $assessment->findings()->create([
            'type' => $rawRisk['type'], 'description' => $rawRisk['description'],
            'probability' => 4, 'impact' => 4, // Human-edited score differs from raw AI score.
            'risk_score' => 16, 'severity' => 'High',
        ]);
        $folder = storage_path('framework/testing/risk-export-test');
        File::deleteDirectory($folder);
        try {
            $this->artisan('risk:export-evaluation', [
                '--assessment-ids' => (string) $assessment->id, '--output' => $folder,
            ])->assertSuccessful();

            $rows = array_map('str_getcsv', file($folder.'/model_outputs.csv'));
            $this->assertCount(2, $rows);
            $this->assertSame('3', $rows[1][4]);
            $this->assertSame('4', $rows[1][5]);
            $this->assertSame(4, $finding->fresh()->probability);
            $this->assertDatabaseCount('risk_assessments', 1);
            $this->assertDatabaseCount('risk_findings', 1);
            $this->assertFileExists($folder.'/stories.csv');
            $this->assertFileExists($folder.'/finding_details.csv');
        } finally {
            File::deleteDirectory($folder);
        }
    }

    public function test_invalid_assessment_ids_are_rejected(): void
    {
        $this->artisan('risk:export-evaluation', [
            '--assessment-ids' => '1,not-an-id',
        ])->assertFailed();
    }
}
