<?php

namespace Tests\Unit;

use App\Services\RiskScoringService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RiskScoringServiceTest extends TestCase
{
    private RiskScoringService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RiskScoringService();
    }

    public function test_all_25_probability_impact_combinations(): void
    {
        // Each row corresponds to impact = 1, 2, 3, 4, 5.
        // Rows correspond to probability = 1, 2, 3, 4, 5.
        $expectedSeverities = [
            ['Low', 'Low', 'Low', 'Low', 'Medium'],
            ['Low', 'Low', 'Medium', 'Medium', 'High'],
            ['Low', 'Medium', 'Medium', 'High', 'High'],
            ['Low', 'Medium', 'High', 'High', 'Critical'],
            ['Medium', 'High', 'High', 'Critical', 'Critical'],
        ];

        $checked = 0;

        for ($probability = 1; $probability <= 5; $probability++) {
            for ($impact = 1; $impact <= 5; $impact++) {
                $result = $this->service->assess($probability, $impact);

                self::assertSame($probability, $result['probability']);
                self::assertSame($impact, $result['impact']);
                self::assertSame($probability * $impact, $result['risk_score']);
                self::assertSame(
                    $expectedSeverities[$probability - 1][$impact - 1],
                    $result['severity'],
                    "Unexpected severity for probability={$probability}, impact={$impact}"
                );
                $checked++;
            }
        }

        self::assertSame(25, $checked);
    }

    public function test_severity_classification_boundaries(): void
    {
        foreach ([
            1 => 'Low', 4 => 'Low',
            5 => 'Medium', 9 => 'Medium',
            10 => 'High', 16 => 'High',
            17 => 'Critical', 25 => 'Critical',
        ] as $score => $expected) {
            self::assertSame($expected, $this->service->classifySeverity($score));
        }
    }

    public function test_probability_outside_1_to_5_is_rejected(): void
    {
        foreach ([0, 6, -1] as $invalid) {
            try {
                $this->service->calculateScore($invalid, 3);
                self::fail("Probability {$invalid} should be rejected.");
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('Probability', $exception->getMessage());
            }
        }
    }

    public function test_impact_outside_1_to_5_is_rejected(): void
    {
        foreach ([0, 6, -1] as $invalid) {
            try {
                $this->service->calculateScore(3, $invalid);
                self::fail("Impact {$invalid} should be rejected.");
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('Impact', $exception->getMessage());
            }
        }
    }

    public function test_score_outside_1_to_25_is_rejected(): void
    {
        foreach ([0, 26, -1] as $invalid) {
            try {
                $this->service->classifySeverity($invalid);
                self::fail("Risk score {$invalid} should be rejected.");
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('Risk score', $exception->getMessage());
            }
        }
    }
}
