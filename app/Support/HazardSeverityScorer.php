<?php

namespace App\Support;

class HazardSeverityScorer
{
    /**
     * @return array{
     *     score: int,
     *     severity_rank: int,
     *     points: array{hazard_condition: int, affected_individuals: int, trapped: int, evacuation: int, medical: int}
     * }
     */
    public function assess(
        int $hazardCondition,
        int $affectedIndividuals,
        string $trapped,
        string $evacuation,
        string $medical,
    ): array {
        $points = [
            'hazard_condition' => match ($hazardCondition) {
                1 => 0,
                2 => 2,
                3 => 4,
                4 => 6,
                default => throw new \InvalidArgumentException('Hazard condition must be between 1 and 4.'),
            },
            'affected_individuals' => match (true) {
                $affectedIndividuals === 0 => 0,
                $affectedIndividuals <= 4 => 1,
                $affectedIndividuals <= 9 => 2,
                default => 3,
            },
            'trapped' => $trapped === 'yes' ? 5 : 0,
            'evacuation' => $evacuation === 'yes' ? 2 : 0,
            'medical' => $medical === 'yes' ? 3 : 0,
        ];
        $score = array_sum($points);

        $severityRank = $trapped === 'yes'
            ? 4
            : match (true) {
                $score >= 10 => 4,
                $score >= 6 => 3,
                $score >= 3 => 2,
                default => 1,
            };

        return [
            'score' => $score,
            'severity_rank' => $severityRank,
            'points' => $points,
        ];
    }
}
