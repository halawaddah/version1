<?php

namespace Tests\Unit;

use App\Integrations\Taiga\TaigaMapper;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TaigaMapperTest extends TestCase
{
    public function test_it_maps_a_taiga_project(): void
    {
        $mapper = new TaigaMapper;

        $project = $mapper->mapProject([
            'id' => 1,
            'name' => 'Risk Assessment Tool',
            'slug' => 'risk-assessment-tool',
            'description' => 'Graduation project',
            'permalink' => 'http://localhost:9000/project/risk-assessment-tool',
        ]);

        $this->assertSame('1', $project->externalId);
        $this->assertSame('Risk Assessment Tool', $project->name);
        $this->assertSame('risk-assessment-tool', $project->slug);
    }

    public function test_it_maps_a_taiga_user_story(): void
    {
        $mapper = new TaigaMapper;

        $story = $mapper->mapUserStory([
            'id' => 14,
            'ref' => 73,
            'project' => [
                'id' => 1,
            ],
            'subject' => 'Risk Matrix',
            'description' => 'Display risks visually',
            'status' => [
                'name' => 'New',
            ],
            'permalink' => 'http://localhost:9000/project/test/us/73',
        ]);

        $this->assertSame('14', $story->externalId);
        $this->assertSame('1', $story->externalProjectId);
        $this->assertSame('73', $story->externalRef);
        $this->assertSame('Risk Matrix', $story->subject);
        $this->assertSame('New', $story->status);
    }

    public function test_it_supports_scalar_project_id(): void
    {
        $mapper = new TaigaMapper;

        $story = $mapper->mapUserStory([
            'id' => 20,
            'project' => 5,
            'subject' => 'Secure Login',
        ]);

        $this->assertSame('5', $story->externalProjectId);
    }

    public function test_it_rejects_user_story_without_id(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $mapper = new TaigaMapper;

        $mapper->mapUserStory([
            'project' => 1,
            'subject' => 'Invalid Story',
        ]);
    }
}
