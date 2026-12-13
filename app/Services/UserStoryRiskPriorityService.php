<?php

namespace App\Services;

use App\Models\RiskFinding;

/**
 * US-35/39: priority of a User Story is its highest VALID risk score
 * from the latest completed assessment. Not an Agile backlog rank.
 */
final class UserStoryRiskPriorityService
{
    /** @param iterable<RiskFinding> $findings */
    public function summarize(iterable $findings, RiskScoringService $scoring): array
    {
        $result = [];
        foreach ($findings as $finding) {
            $story = $finding->riskAssessment?->userStory;
            if (!$story) {
                continue;
            }
            $id = $story->id;
            if (!isset($result[$id])) {
                $result[$id] = [
                    'story' => $story,
                    'project' => $story->project,
                    'score' => null,
                    'priority' => 'Unscored',
                    'scored_findings' => 0,
                    'unscored_findings' => 0,
                    'total_findings' => 0,
                ];
            }
            $result[$id]['total_findings']++;
            $p = $finding->probability;
            $i = $finding->impact;
            $valid = $p !== null && $i !== null
                && $p >= 1 && $p <= 5 && $i >= 1 && $i <= 5
                && $finding->risk_score === $p * $i;
            if (!$valid) {
                $result[$id]['unscored_findings']++;
                continue;
            }
            $result[$id]['scored_findings']++;
            if ($result[$id]['score'] === null || $finding->risk_score > $result[$id]['score']) {
                $result[$id]['score'] = $finding->risk_score;
                $result[$id]['priority'] = $scoring->classifySeverity($finding->risk_score);
            }
        }
        return $result;
    }
}
