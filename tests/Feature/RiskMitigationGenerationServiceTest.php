<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\RiskFinding;
use App\Services\AI\Contracts\StructuredOutputProviderInterface;
use App\Services\AI\LlmProviderManager;
use App\Services\AI\RiskMitigationGenerationService;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class RiskMitigationGenerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function finding(bool $completed = true): RiskFinding
    {
        $integration = Integration::create(['name' => 'Mitigation generator', 'provider' => 'taiga']);
        Project::create(['integration_id' => $integration->id, 'external_id' => 'p1', 'name' => 'Project']);
        $story = app(UserStorySyncService::class)->sync($integration, new UserStoryData(
            externalId: 's1', externalProjectId: 'p1', subject: 'Login',
            description: 'Users should be able to sign in.', status: 'New'
        ));
        $config = AiModelConfig::create([
            'name' => 'Fake local configuration', 'provider' => 'openai',
            'model' => 'test-model', 'api_key' => 'not-a-real-key', 'is_active' => true,
        ]);
        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id,
            'ai_model_config_id' => $config->id,
            'status' => $completed ? 'completed' : 'failed',
        ]);
        return $assessment->findings()->create([
            'type' => 'Requirement ambiguity',
            'description' => 'Login acceptance criteria are incomplete.',
        ]);
    }

    private function fakeResponse(array $response): void
    {
        $provider = Mockery::mock(StructuredOutputProviderInterface::class);
        $provider->shouldReceive('generateStructured')->once()
            ->withArgs(function ($config, $prompt, $schema, $name) {
                return $name === 'risk_mitigation_recommendations'
                    && str_contains($prompt, 'Login acceptance criteria are incomplete.')
                    && $schema['type'] === 'object';
            })
            ->andReturn($response);
        $manager = Mockery::mock(LlmProviderManager::class);
        $manager->shouldReceive('resolve')->once()->andReturn($provider);
        $this->app->instance(LlmProviderManager::class, $manager);
    }

    public function test_valid_ai_recommendations_are_saved_as_unapproved_drafts(): void
    {
        $finding = $this->finding();
        $this->fakeResponse(['recommendations' => [
            ['recommendation' => 'Define testable login acceptance criteria.',
             'rationale' => 'The current login criteria are incomplete.'],
            ['recommendation' => 'Document login error and recovery behavior.',
             'rationale' => 'The story does not specify failure handling.'],
        ]]);

        $saved = app(RiskMitigationGenerationService::class)->generate($finding);

        $this->assertCount(2, $saved);
        $this->assertDatabaseCount('risk_mitigations', 2);
        $this->assertSame('draft', $saved[0]->fresh()->status);
        $this->assertSame('ai', $saved[0]->fresh()->source);
        $this->assertSame($finding->id, $saved[0]->fresh()->risk_finding_id);
    }

    public function test_rejects_invalid_model_output_without_partial_writes(): void
    {
        $finding = $this->finding();
        $this->fakeResponse(['recommendations' => [
            ['recommendation' => 'Define testable login acceptance criteria.',
             'rationale' => 'The current login criteria are incomplete.'],
            ['recommendation' => '', 'rationale' => 'Missing recommendation text.'],
        ]]);
        try {
            app(RiskMitigationGenerationService::class)->generate($finding);
            $this->fail('Expected malformed model output to be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('incomplete', $exception->getMessage());
        }
        $this->assertDatabaseCount('risk_mitigations', 0);
    }

    public function test_rejects_duplicate_generation(): void
    {
        $finding = $this->finding();
        $finding->mitigations()->create(['recommendation' => 'Existing mitigation draft.']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already has mitigation');
        app(RiskMitigationGenerationService::class)->generate($finding);
    }

    public function test_rejects_incomplete_assessment(): void
    {
        $finding = $this->finding(false);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('completed risk assessment');
        app(RiskMitigationGenerationService::class)->generate($finding);
    }
}
