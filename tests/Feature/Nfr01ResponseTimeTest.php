<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Nfr01ResponseTimeTest extends TestCase
{
    use RefreshDatabase;

    private const MAX_RESPONSE_SECONDS = 2.0;
    private const SAMPLE_COUNT = 5;

    private function dashboardUser(): User
    {
        $role = Role::create([
            'name' => 'NFR01 Dashboard Tester',
            'slug' => 'nfr01-dashboard-tester',
        ]);

        $permission = Permission::firstOrCreate(
            ['slug' => 'dashboard.risks.view'],
            [
                'name' => 'View risk dashboard',
                'is_system' => true,
            ]
        );

        $role->permissions()->attach($permission);

        return User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);
    }

    public function test_risk_dashboard_response_time_is_under_two_seconds(): void
    {
        $this->actingAs($this->dashboardUser());

        // Warm up the route before collecting measurements.
        $this->get(route('risk-dashboard.index'))
            ->assertOk();

        $measurements = [];

        for ($sample = 0; $sample < self::SAMPLE_COUNT; $sample++) {
            $start = hrtime(true);

            $response = $this->get(
                route('risk-dashboard.index')
            );

            $elapsed = (hrtime(true) - $start) / 1_000_000_000;

            $response->assertOk();

            $measurements[] = $elapsed;

            $this->assertLessThanOrEqual(
                self::MAX_RESPONSE_SECONDS,
                $elapsed,
                sprintf(
                    'NFR-01 failed: Dashboard response took %.3f seconds on sample %d.',
                    $elapsed,
                    $sample + 1
                )
            );
        }

        $average = array_sum($measurements) / count($measurements);
        $maximum = max($measurements);

        fwrite(
            STDERR,
            sprintf(
                "\nNFR-01 Risk Dashboard: Average %.3f s | Maximum %.3f s | Samples %d\n",
                $average,
                $maximum,
                count($measurements)
            )
        );
    }

    public function test_risk_dashboard_response_time_with_100_stories(): void
    {
        $integration = Integration::create([
            'name' => 'NFR01 Performance Taiga',
            'provider' => 'taiga',
        ]);

        $project = Project::create([
            'integration_id' => $integration->id,
            'external_id' => 'NFR01-PROJECT',
            'name' => 'NFR01 Performance Project',
        ]);

        for ($i = 1; $i <= 100; $i++) {
            $story = UserStory::create([
                'integration_id' => $integration->id,
                'project_id' => $project->id,
                'external_id' => 'NFR01-STORY-' . $i,
                'subject' => 'Performance Test Story ' . $i,
                'status' => 'New',
            ]);

            $assessment = RiskAssessment::create([
                'user_story_id' => $story->id,
                'status' => 'completed',
            ]);

            $assessment->findings()->create([
                'type' => 'Requirement Gap',
                'description' => 'Acceptance criteria require clarification.',
                'probability' => 3,
                'impact' => 4,
                'risk_score' => 12,
                'review_status' => 'pending',
            ]);
        }

        $this->actingAs($this->dashboardUser());

        // Warm up the dashboard before measuring.
        $this->get(route('risk-dashboard.index'))
            ->assertOk()
            ->assertViewHas('totalFindings', 100);

        $measurements = [];

        for ($sample = 1; $sample <= self::SAMPLE_COUNT; $sample++) {
            $start = hrtime(true);

            $response = $this->get(
                route('risk-dashboard.index')
            );

            $elapsed = (hrtime(true) - $start) / 1_000_000_000;

            $response->assertOk();

            $measurements[] = $elapsed;

            $this->assertLessThanOrEqual(
                self::MAX_RESPONSE_SECONDS,
                $elapsed,
                sprintf(
                    'NFR-01 failed: Dashboard took %.3f seconds with 100 stories on sample %d.',
                    $elapsed,
                    $sample
                )
            );
        }

        $average = array_sum($measurements) / count($measurements);
        $maximum = max($measurements);

        fwrite(
            STDERR,
            sprintf(
                "\nNFR-01 Dashboard (100 stories): Average %.3f s | Maximum %.3f s | Samples %d\n",
                $average,
                $maximum,
                count($measurements)
            )
        );
    }

    public function test_main_pages_response_time_is_under_two_seconds(): void
    {
        $role = Role::create([
            'name' => 'NFR01 Main Pages Tester',
            'slug' => 'nfr01-main-pages-tester',
        ]);

        $pages = [
            'user-stories.index' => 'user-stories.view',
            'risk-assessments.index' => 'risk-assessments.view',
            'projects.index' => 'projects.view',
            'risk-reports.index' => 'reports.generate',
        ];

        foreach ($pages as $routeName => $permissionSlug) {
            $permission = Permission::firstOrCreate(
                ['slug' => $permissionSlug],
                [
                    'name' => 'NFR01 ' . $permissionSlug,
                    'is_system' => true,
                ]
            );

            $role->permissions()->syncWithoutDetaching([
                $permission->id,
            ]);
        }

        $user = User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);

        $this->actingAs($user);

        foreach ($pages as $routeName => $permissionSlug) {
            $url = route($routeName);

            // Warm up the page before measuring.
            $this->get($url)->assertOk();

            $measurements = [];

            for ($sample = 1; $sample <= self::SAMPLE_COUNT; $sample++) {
                $start = hrtime(true);

                $response = $this->get($url);

                $elapsed = (hrtime(true) - $start) / 1_000_000_000;

                $response->assertOk();

                $measurements[] = $elapsed;

                $this->assertLessThanOrEqual(
                    self::MAX_RESPONSE_SECONDS,
                    $elapsed,
                    sprintf(
                        'NFR-01 failed: %s took %.3f seconds on sample %d.',
                        $routeName,
                        $elapsed,
                        $sample
                    )
                );
            }

            $average = array_sum($measurements) / count($measurements);
            $maximum = max($measurements);

            fwrite(
                STDERR,
                sprintf(
                    "\nNFR-01 %s: Average %.3f s | Maximum %.3f s | Samples %d\n",
                    $routeName,
                    $average,
                    $maximum,
                    count($measurements)
                )
            );
        }
    }
}
