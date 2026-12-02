<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Deterministic scoring for a single identified risk finding.
 * Probability and impact each range from 1 to 5.
 */
final class RiskScoringService
{
    public function calculateScore(int $probability, int $impact): int
    {
        $this->assertRating($probability, 'Probability');
        $this->assertRating($impact, 'Impact');

        return $probability * $impact;
    }

    public function classifySeverity(int $score): string
    {
        if ($score < 1 || $score > 25) {
            throw new InvalidArgumentException('Risk score must be between 1 and 25.');
        }

        return match (true) {
            $score <= 4 => 'Low',
            $score <= 9 => 'Medium',
            $score <= 16 => 'High',
            default => 'Critical',
        };
    }

    /** @return array{probability: int, impact: int, risk_score: int, severity: string} */
    public function assess(int $probability, int $impact): array
    {
        $score = $this->calculateScore($probability, $impact);

        return [
            'probability' => $probability,
            'impact' => $impact,
            'risk_score' => $score,
            'severity' => $this->classifySeverity($score),
        ];
    }

    private function assertRating(int $value, string $name): void
    {
        if ($value < 1 || $value > 5) {
            throw new InvalidArgumentException("{$name} must be between 1 and 5.");
        }
    }
}
