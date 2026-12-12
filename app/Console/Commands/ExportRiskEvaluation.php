<?php

namespace App\Console\Commands;

use App\Models\RiskAssessment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Throwable;

/**
 * Read-only export of completed assessments to the offline Python evaluation module.
 * Does not export credentials, users, raw LLM responses, or human-review decisions.
 */
class ExportRiskEvaluation extends Command
{
    protected $signature = 'risk:export-evaluation
        {--assessment-ids= : Comma-separated assessment IDs; defaults to all completed assessments}
        {--output= : Output folder (defaults to python-evaluation/data/laravel_export)}';

    protected $description = 'Export completed risk assessments to Python-compatible CSV files (read-only)';

    public function handle(): int
    {
        try {
            $ids = $this->parseIds($this->option('assessment-ids'));
            $folder = $this->option('output') ?: base_path('python-evaluation/data/laravel_export');

            // Guard against exporting to the project root or the existing curated pilot data.
            $folder = rtrim($folder, '/\\');
            if ($folder === '' || in_array(str_replace('\\', '/', $folder), ['/', '.', '..'], true)) {
                throw new InvalidArgumentException('Specify a dedicated export directory.');
            }
            $base = realpath(base_path());
            $resolved = realpath($folder);
            if ($resolved !== false && ($resolved === $base || $resolved === realpath(base_path('python-evaluation/data')))) {
                throw new InvalidArgumentException('Do not export into the project root or pilot data folder.');
            }
            File::ensureDirectoryExists($folder);

            $stories = [];
            $outputs = [];
            $details = [];

            $query = RiskAssessment::query()
                ->where('status', 'completed')
                ->with(['userStory.project', 'aiModelConfig', 'findings'])
                ->orderBy('id');
            if ($ids !== null) {
                $query->whereIn('id', $ids);
            }

            foreach ($query->cursor() as $assessment) {
                // With cursor(), eager loading may vary by Laravel version; load explicitly.
                $assessment->loadMissing(['userStory.project', 'aiModelConfig', 'findings']);
                $story = $assessment->userStory;
                if (! $story) {
                    $this->warn("Skipping assessment {$assessment->id}: story missing.");
                    continue;
                }

                $storyId = 'DB-'.$story->id;
                $stories[$storyId] = [
                    $storyId,
                    $story->subject,
                    $story->project?->name ?? '',
                    $story->description ?? '',
                    '', // Acceptance criteria are not stored in a separate column.
                    $story->external_ref ?? $story->taiga_ref ?? '',
                ];

                $version = $assessment->prompt_version === null
                    ? 'unknown' : 'v'.$assessment->prompt_version;
                // Prefer the immutable original LLM response. Human review can
                // change or remove stored findings and must not rewrite baseline data.
                $originalRisks = $assessment->raw_response['identified_risks'] ?? null;
                if (is_array($originalRisks)) {
                    foreach ($originalRisks as $index => $risk) {
                        if (! is_array($risk)) {
                            continue;
                        }
                        $p = $risk['probability'] ?? null;
                        $i = $risk['impact'] ?? null;
                        if (! is_int($p) || ! is_int($i) || $p < 1 || $p > 5 || $i < 1 || $i > 5) {
                            $p = null;
                            $i = null;
                        }
                        $type = (string) ($risk['type'] ?? '');
                        $description = (string) ($risk['description'] ?? '');
                        $matchingFindings = $assessment->findings->filter(
                            fn ($finding) => $finding->type === $type && $finding->description === $description
                        );
                        $findingId = $matchingFindings->count() === 1 ? $matchingFindings->first()->id : '';
                        $outputs[] = [$storyId, $version, $assessment->id, $type, $p ?? '', $i ?? ''];
                        $details[] = [
                            $storyId, $version, $assessment->id, $findingId, $type, $description,
                            $risk['technical_details'] ?? '', $risk['scoring_evidence'] ?? '',
                            $p ?? '', $i ?? '', $assessment->aiModelConfig?->name ?? '',
                            $assessment->analyzed_at?->toIso8601String() ?? '', 'original_raw_response',
                        ];
                    }
                } else {
                    // Legacy assessments with missing raw JSON: unknown original ratings.
                    foreach ($assessment->findings->sortBy('id') as $finding) {
                        $outputs[] = [$storyId, $version, $assessment->id, $finding->type, '', ''];
                        $details[] = [
                            $storyId, $version, $assessment->id, $finding->id,
                            $finding->type, $finding->description, $finding->technical_details ?? '',
                            '', '', '', $assessment->aiModelConfig?->name ?? '',
                            $assessment->analyzed_at?->toIso8601String() ?? '', 'unavailable',
                        ];
                    }
                }
            }

            ksort($stories);
            $this->writeCsv($folder.'/stories.csv',
                ['story_id', 'title', 'project', 'user_story', 'acceptance_criteria', 'taiga_ref'],
                array_values($stories));
            $this->writeCsv($folder.'/model_outputs.csv',
                ['story_id', 'prompt_version', 'assessment_id', 'risk_type_as_displayed', 'probability', 'impact'],
                $outputs);
            $this->writeCsv($folder.'/finding_details.csv',
                ['story_id', 'prompt_version', 'assessment_id', 'finding_id', 'risk_type', 'description',
                 'technical_details', 'scoring_evidence', 'probability', 'impact', 'ai_model_name',
                 'analyzed_at', 'rating_source'], $details);

            $this->info('Exported '.count($stories).' stories and '.count($outputs).' findings to '.$folder);
            $this->info('Note: This is descriptive model output, NOT approved ground truth.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Export failed: '.$e->getMessage());
            return self::FAILURE;
        }
    }

    private function parseIds(?string $value): ?array
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $parts = explode(',', $value);
        $ids = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '' || ! ctype_digit($part) || (int) $part < 1) {
                throw new InvalidArgumentException('assessment-ids must be a comma-separated list of positive integers.');
            }
            $ids[] = (int) $part;
        }
        return array_values(array_unique($ids));
    }

    private function writeCsv(string $path, array $header, array $rows): void
    {
        $handle = fopen($path, 'wb');
        if (! $handle) {
            throw new InvalidArgumentException("Cannot write {$path}");
        }
        try {
            fwrite($handle, "\xEF\xBB\xBF"); // Excel-compatible UTF-8
            fputcsv($handle, $header, ',', '"', '');
            foreach ($rows as $row) {
                // Neutralize spreadsheet formulas without changing ordinary text.
                $safe = array_map(static function ($value) {
                    $value = (string) ($value ?? '');
                    return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'".$value : $value;
                }, $row);
                fputcsv($handle, $safe, ',', '"', '');
            }
        } finally {
            fclose($handle);
        }
    }
}
