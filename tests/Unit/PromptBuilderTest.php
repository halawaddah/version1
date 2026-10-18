<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\PromptTemplateVersion;
use App\Models\UserStory;
use App\Services\AI\PromptBuilder;
use Tests\TestCase;

class PromptBuilderTest extends TestCase
{
    private PromptBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder = new PromptBuilder();
    }

    public function test_it_replaces_all_placeholders(): void
    {
        $project = new Project([
            'name' => 'Risk Assessment Tool',
        ]);

        $story = new UserStory([
            'subject' => 'Secure User Login',
            'description' => 'Users can log in securely.',
            'status' => 'New',
            'sprint' => 'Sprint 2',
        ]);

        $story->setRelation('project', $project);

        $version = new PromptTemplateVersion([
            'content' =>
                'Title: {{user_story_title}}' . "\n" .
                'Description: {{user_story_description}}' . "\n" .
                'Status: {{user_story_status}}' . "\n" .
                'Sprint: {{user_story_sprint}}' . "\n" .
                'Project: {{project_name}}',
        ]);

        $result = $this->builder->build($story, $version);

        $this->assertSame(
            "Title: Secure User Login\n" .
            "Description: Users can log in securely.\n" .
            "Status: New\n" .
            "Sprint: Sprint 2\n" .
            "Project: Risk Assessment Tool",
            $result
        );
    }

    public function test_it_replaces_missing_values_with_not_provided(): void
    {
        $story = new UserStory([
            'subject' => '',
            'description' => null,
            'status' => '',
            'sprint' => null,
        ]);

        $story->setRelation('project', null);

        $version = new PromptTemplateVersion([
            'content' =>
                '{{user_story_title}}|' .
                '{{user_story_description}}|' .
                '{{user_story_status}}|' .
                '{{user_story_sprint}}|' .
                '{{project_name}}',
        ]);

        $result = $this->builder->build($story, $version);

        $this->assertSame(
            'Not provided|Not provided|Not provided|' .
            'Not provided|Not provided',
            $result
        );
    }

    public function test_it_trims_extra_whitespace(): void
    {
        $story = new UserStory([
            'subject' => '  Secure Login  ',
        ]);

        $story->setRelation('project', null);

        $version = new PromptTemplateVersion([
            'content' => 'Story: {{user_story_title}}',
        ]);

        $result = $this->builder->build($story, $version);

        $this->assertSame(
            'Story: Secure Login',
            $result
        );
    }

    public function test_it_uses_the_supplied_prompt_version_content(): void
    {
        $story = new UserStory([
            'subject' => 'Payment Processing',
        ]);

        $story->setRelation('project', null);

        $version = new PromptTemplateVersion([
            'version' => 2,
            'content' => 'Analyze: {{user_story_title}}',
        ]);

        $result = $this->builder->build($story, $version);

        $this->assertSame(
            'Analyze: Payment Processing',
            $result
        );
    }
}
