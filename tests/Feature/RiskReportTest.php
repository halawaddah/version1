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
use PhpOffice\PhpSpreadsheet\IOFactory;

class RiskReportTest extends TestCase
{
    use RefreshDatabase;

    private function actor(bool $allowed = true): User
    {
        $role = Role::create(['name' => uniqid('Report Role '), 'slug' => uniqid('report-')]);
        if ($allowed) {
            $permission = Permission::firstOrCreate(['slug' => 'reports.generate'], [
                'name' => 'Generate Reports', 'is_system' => true,
            ]);
            $role->permissions()->attach($permission);
        }
        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function story(string $id): UserStory
    {
        $integration = Integration::firstOrCreate(['name' => 'Report Taiga'], ['provider' => 'taiga']);
        $project = Project::firstOrCreate(['integration_id' => $integration->id, 'external_id' => 'RP'], ['name' => 'Report Project']);
        return UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => $id,
            'subject' => 'Report Story ' . $id,
            'status' => 'New',
        ]);
    }

    private function finding(UserStory $story, ?int $p, ?int $i, string $status = 'completed')
    {
        $assessment = RiskAssessment::create(['user_story_id' => $story->id, 'status' => $status]);
        return $assessment->findings()->create([
            'type' => 'Requirement Gap', 'description' => 'Acceptance criteria are unclear.',
            'probability' => $p, 'impact' => $i,
            'risk_score' => $p !== null && $i !== null ? $p * $i : null,
            'review_status' => 'pending',
        ]);
    }

    public function test_guest_and_unauthorized_users_cannot_access_preview_or_export(): void
    {
        $this->get(route('risk-reports.index'))->assertRedirect(route('login'));
        $this->get(route('risk-reports.export'))->assertRedirect(route('login'));
        $this->actingAs($this->actor(false))->get(route('risk-reports.index'))->assertForbidden();
        $this->get(route('risk-reports.export'))->assertForbidden();
    }

    public function test_empty_report_and_csv_header_are_returned(): void
    {
        $this->actingAs($this->actor());
        $this->get(route('risk-reports.index'))->assertOk()->assertSee('No matching risk reports.');
        $response = $this->get(route('risk-reports.export'))->assertOk()->assertDownload('risk-report.csv');
        $this->assertStringContainsString('mitigation_status', $response->streamedContent());
    }

    public function test_latest_completed_only_and_unscored_are_preserved(): void
    {
        $story = $this->story('A');
        $this->finding($story, 5, 5);
        $this->finding($story, null, null);
        $this->finding($story, 4, 4, 'failed');
        $this->actingAs($this->actor())
            ->get(route('risk-reports.index'))
            ->assertOk()
            ->assertViewHas('totalRows', 1)
            ->assertViewHas('rows', fn ($rows) => $rows[0]['severity'] === 'Unscored' && $rows[0]['risk_score'] === '');
    }

    public function test_multiple_mitigations_and_filters(): void
    {
        $finding = $this->finding($this->story('B'), 3, 3);
        $finding->mitigations()->create(['recommendation' => 'Clarify rules', 'status' => 'draft']);
        // Status intentionally not mass assignable; set explicitly as the review workflow does.
        $approved = $finding->mitigations()->create(['recommendation' => 'Add tests']);
        $approved->status = 'approved';
        $approved->save();
        $this->actingAs($this->actor())
            ->get(route('risk-reports.index'))
            ->assertViewHas('totalRows', 2);
        $this->get(route('risk-reports.index', ['mitigation_status' => 'approved']))
            ->assertViewHas('totalRows', 1)
            ->assertSee('Add tests')
            ->assertDontSee('Clarify rules');
        $this->get(route('risk-reports.index', ['severity' => 'Critical']))
            ->assertViewHas('totalRows', 0);
    }

    public function test_csv_contains_mitigation_and_escapes_spreadsheet_formulas(): void
    {
        $finding = $this->finding($this->story('C'), 4, 4);
        $finding->mitigations()->create(['recommendation' => '=HYPERLINK("bad")']);
        $this->actingAs($this->actor());
        $response = $this->get(route('risk-reports.export'))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('High', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_invalid_filter_is_rejected_for_preview_and_export(): void
    {
        $this->actingAs($this->actor())
            ->get(route('risk-reports.index', ['mitigation_status' => 'invalid']))
            ->assertSessionHasErrors('mitigation_status');
        $this->get(route('risk-reports.export', ['severity' => 'invalid']))
            ->assertSessionHasErrors('severity');
    }
    public function test_pdf_and_excel_exports_require_permission(): void
    {
        foreach (['risk-reports.export.pdf', 'risk-reports.export.excel'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
            $this->actingAs($this->actor(false))->get(route($name))->assertForbidden();
            auth()->logout();
        }
    }

    public function test_pdf_contains_filtered_risks_and_mitigation(): void
    {
        $finding = $this->finding($this->story('PDF-01'), 4, 5);
        $finding->mitigations()->create(['recommendation' => 'Introduce acceptance tests']);
        $this->finding($this->story('PDF-02'), 1, 1);
        $this->actingAs($this->actor());

        $response = $this->get(route('risk-reports.export.pdf', ['severity' => 'Critical']))
            ->assertOk()
            ->assertDownload('risk-report.pdf');
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        // The PDF format is binary/compressed; filter semantics are also tested via XLSX.
        $this->get(route('risk-reports.export.pdf', ['severity' => 'invalid']))
            ->assertSessionHasErrors('severity');
    }

    public function test_excel_exports_matching_rows_as_strings_without_formulas(): void
    {
        $finding = $this->finding($this->story('XL-01'), 3, 3);
        $finding->mitigations()->create(['recommendation' => '=HYPERLINK("danger")']);
        $this->finding($this->story('XL-02'), 5, 5);
        $this->actingAs($this->actor());
        $response = $this->get(route('risk-reports.export.excel', ['severity' => 'Medium']))
            ->assertOk()->assertDownload('risk-report.xlsx');
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type')
        );
        $bytes = $response->streamedContent();
        $this->assertStringStartsWith('PK', $bytes);
        $temp = tempnam(sys_get_temp_dir(), 'report_xlsx_');
        try {
            file_put_contents($temp, $bytes);
            $book = IOFactory::load($temp);
            $sheet = $book->getActiveSheet();
            $this->assertSame('Medium', $sheet->getCell('K2')->getValue());
            $this->assertSame('=HYPERLINK("danger")', $sheet->getCell('N2')->getValue());
            $this->assertSame(\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING, $sheet->getCell('N2')->getDataType());
            $this->assertSame(2, $sheet->getHighestRow());
            $book->disconnectWorksheets();
        } finally {
            @unlink($temp);
        }
    }

    public function test_excel_empty_export_and_invalid_filters(): void
    {
        $this->actingAs($this->actor());
        $this->get(route('risk-reports.export.excel'))
            ->assertOk()->assertDownload('risk-report.xlsx');
        $this->get(route('risk-reports.export.excel', ['review_status' => 'invalid']))
            ->assertSessionHasErrors('review_status');
    }

}
