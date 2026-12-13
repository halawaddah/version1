<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\RiskFinding;
use App\Services\RiskScoringService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RiskReportController extends Controller
{
    private function filters(Request $request): array
    {
        return $request->validate([
            'project' => ['nullable', 'integer', 'exists:projects,id'],
            'severity' => ['nullable', 'in:Low,Medium,High,Critical,Unscored'],
            'review_status' => ['nullable', 'in:pending,approved'],
            'mitigation_status' => ['nullable', 'in:none,draft,pending,approved'],
        ]);
    }

    /** Use the same latest-completed-per-story snapshot rule as Risk Dashboard. */
    private function findings(array $filters): Builder
    {
        $latestCompleted = RiskAssessment::query()
            ->selectRaw('MAX(id)')
            ->where('status', 'completed')
            ->groupBy('user_story_id');

        $query = RiskFinding::query()
            ->whereIn('risk_assessment_id', $latestCompleted)
            ->with(['riskAssessment.userStory.project', 'mitigations']);

        if (isset($filters['project'])) {
            $query->whereHas('riskAssessment.userStory', fn ($q) =>
                $q->where('project_id', $filters['project']));
        }

        return $query->orderBy('risk_findings.id');
    }

    private function severity(RiskFinding $finding, RiskScoringService $scoring): string
    {
        $p = $finding->probability;
        $i = $finding->impact;
        if ($p === null || $i === null || $p < 1 || $p > 5 || $i < 1 || $i > 5 ||
            $finding->risk_score !== $p * $i) {
            return 'Unscored';
        }
        return $scoring->classifySeverity($p * $i);
    }

    /** One row per finding/mitigation; findings with no recommendations retain one blank mitigation row. */
    private function matchingRows(array $filters, RiskScoringService $scoring): \Generator
    {
        foreach ($this->findings($filters)->lazy(200) as $finding) {
            $severity = $this->severity($finding, $scoring);
            if (isset($filters['severity']) && $filters['severity'] !== $severity) {
                continue;
            }
            if (isset($filters['review_status']) && $filters['review_status'] !== $finding->review_status) {
                continue;
            }
            $mitigations = $finding->mitigations;
            if (isset($filters['mitigation_status'])) {
                $mitigations = $filters['mitigation_status'] === 'none'
                    ? ($mitigations->isEmpty() ? collect([null]) : collect())
                    : $mitigations->where('status', $filters['mitigation_status']);
            } elseif ($mitigations->isEmpty()) {
                $mitigations = collect([null]);
            }

            foreach ($mitigations as $mitigation) {
                $story = $finding->riskAssessment->userStory;
                yield [
                    'project' => $story?->project?->name ?? '',
                    'story_id' => $story?->id ?? '',
                    'story_subject' => $story?->subject ?? '',
                    'assessment_id' => $finding->risk_assessment_id,
                    'finding_id' => $finding->id,
                    'risk_type' => $finding->type,
                    'risk_description' => $finding->description,
                    'probability' => $severity === 'Unscored' ? '' : $finding->probability,
                    'impact' => $severity === 'Unscored' ? '' : $finding->impact,
                    'risk_score' => $severity === 'Unscored' ? '' : $finding->risk_score,
                    'severity' => $severity,
                    'finding_review_status' => $finding->review_status,
                    'mitigation_id' => $mitigation?->id ?? '',
                    'recommendation' => $mitigation?->recommendation ?? '',
                    'rationale' => $mitigation?->rationale ?? '',
                    'mitigation_status' => $mitigation?->status ?? 'none',
                ];
            }
        }
    }

    public function index(Request $request, RiskScoringService $scoring)
    {
        $filters = $this->filters($request);
        $rows = [];
        $count = 0;
        foreach ($this->matchingRows($filters, $scoring) as $row) {
            $count++;
            if ($count <= 100) {
                $rows[] = $row;
            }
        }
        return view('risk-reports.index', [
            'filters' => $filters,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
            'rows' => $rows,
            'totalRows' => $count,
            'resultsLimited' => $count > 100,
        ]);
    }

    /** PDF and XLSX use exactly the same latest-completed snapshot and filters as CSV. */
    public function exportPdf(Request $request, RiskScoringService $scoring)
    {
        $filters = $this->filters($request);
        $rows = iterator_to_array($this->matchingRows($filters, $scoring), false);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('risk-reports.pdf', [
            'rows' => $rows,
            'filters' => $filters,
        ])->render(), 'UTF-8');
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="risk-report.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportExcel(Request $request, RiskScoringService $scoring): StreamedResponse
    {
        $filters = $this->filters($request);
        return response()->streamDownload(function () use ($filters, $scoring) {
            $workbook = new Spreadsheet();
            try {
                $sheet = $workbook->getActiveSheet();
                $sheet->setTitle('Risk Report');
                $columns = $this->reportColumns();
                foreach (array_values($columns) as $index => $heading) {
                    $sheet->setCellValueExplicit([$index + 1, 1], $heading, DataType::TYPE_STRING);
                }
                $rowNumber = 2;
                foreach ($this->matchingRows($filters, $scoring) as $row) {
                    foreach (array_values($columns) as $index => $key) {
                        // Explicit string type prevents untrusted story/mitigation text
                        // beginning with =, +, -, or @ being evaluated as a formula.
                        $sheet->setCellValueExplicit(
                            [$index + 1, $rowNumber],
                            (string) ($row[$key] ?? ''),
                            DataType::TYPE_STRING
                        );
                    }
                    $rowNumber++;
                }
                $lastColumn = $sheet->getHighestColumn();
                $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
                $sheet->getStyle('A1:' . $lastColumn . '1')->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE8EDF6');
                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:' . $lastColumn . max(1, $rowNumber - 1));
                foreach (range(1, count($columns)) as $col) {
                    $sheet->getColumnDimensionByColumn($col)->setWidth(22);
                }
                $sheet->getColumnDimension('C')->setWidth(36);
                $sheet->getColumnDimension('G')->setWidth(55);
                $sheet->getColumnDimension('N')->setWidth(55);
                $sheet->getColumnDimension('O')->setWidth(55);
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, 'risk-report.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Preserve the established CSV column order for XLSX. */
    private function reportColumns(): array
    {
        return [
            'project', 'story_id', 'story_subject', 'assessment_id', 'finding_id',
            'risk_type', 'risk_description', 'probability', 'impact', 'risk_score',
            'severity', 'finding_review_status', 'mitigation_id', 'recommendation',
            'rationale', 'mitigation_status',
        ];
    }

    public function export(Request $request, RiskScoringService $scoring): StreamedResponse
    {
        $filters = $this->filters($request);
        return response()->streamDownload(function () use ($filters, $scoring) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for spreadsheet compatibility.
            $columns = $this->reportColumns();
            fputcsv($handle, $columns);
            foreach ($this->matchingRows($filters, $scoring) as $row) {
                // A leading =, +, -, @, tab or line break can become an Excel formula.
                $safe = array_map(static function ($value) {
                    $text = (string) $value;
                    if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $text)) {
                        return "'" . $text;
                    }
                    return $text;
                }, array_values($row));
                fputcsv($handle, $safe);
            }
            fclose($handle);
        }, 'risk-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
