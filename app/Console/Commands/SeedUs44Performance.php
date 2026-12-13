<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SeedUs44Performance extends Command
{
    protected $signature = 'us44:seed {--password= : Password for five isolated benchmark accounts}';
    protected $description = 'Seed 1000 risk findings and five readers in an EMPTY, separately named *_perf database only.';

    public function handle(): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $database = (string) $connection->getDatabaseName();
        if ($driver !== 'mysql' || ! preg_match('/_perf$/i', $database)) {
            $this->error('REFUSED: MySQL database name must end with _perf; current: '.$driver.' / '.$database);
            return self::FAILURE;
        }

        foreach (['users', 'projects', 'user_stories', 'risk_assessments', 'risk_findings'] as $table) {
            if (DB::table($table)->exists()) {
                $this->error('REFUSED: database is not empty; table '.$table.' has rows. Use a NEW dedicated performance database.');
                return self::FAILURE;
            }
        }

        $password = (string) $this->option('password');
        if (strlen($password) < 12) {
            $this->error('Use --password with 12+ characters (test database only).');
            return self::FAILURE;
        }

        DB::transaction(function () use ($password): void {
            $now = now();
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'US44 Benchmark Reader', 'slug' => 'us44-reader',
                'description' => 'Temporary benchmark role in isolated database', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'View Risk Dashboard', 'slug' => 'dashboard.risks.view',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('permission_role')->insert([
                'role_id' => $roleId, 'permission_id' => $permissionId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $hashed = Hash::make($password);
            for ($i = 1; $i <= 5; $i++) {
                DB::table('users')->insert([
                    'name' => 'US44 Reader '.$i,
                    'username' => 'us44_reader_'.$i,
                    'email' => 'us44-reader-'.$i.'@example.invalid',
                    'email_verified_at' => $now,
                    'password' => $hashed, 'role' => 'us44-reader', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $projectId = DB::table('projects')->insertGetId([
                'name' => 'US44 Performance Project', 'slug' => 'us44-perf',
                'description' => 'Synthetic benchmark data', 'created_at' => $now, 'updated_at' => $now,
            ]);
            // 200 User Stories x five findings = exactly 1000 Risk Findings.
            // Use one completed assessment per User Story, so dashboard deduplication is exercised.
            for ($story = 1; $story <= 200; $story++) {
                $storyId = DB::table('user_stories')->insertGetId([
                    'project_id' => $projectId, 'subject' => 'US44 synthetic story '.$story,
                    'description' => 'Synthetic User Story for dashboard performance verification.',
                    'status' => 'New', 'created_at' => $now, 'updated_at' => $now,
                ]);
                $assessmentId = DB::table('risk_assessments')->insertGetId([
                    'user_story_id' => $storyId, 'status' => 'completed',
                    'ai_explanation' => 'Synthetic data for performance tests only.',
                    'analyzed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $batch = [];
                for ($j = 1; $j <= 5; $j++) {
                    $p = (($story + $j - 2) % 5) + 1;
                    $impact = (($story * 3 + $j - 2) % 5) + 1;
                    $score = $p * $impact;
                    $severity = $score <= 4 ? 'Low' : ($score <= 9 ? 'Medium' : ($score <= 16 ? 'High' : 'Critical'));
                    $batch[] = [
                        'risk_assessment_id' => $assessmentId,
                        'type' => 'US44 Synthetic Risk',
                        'description' => 'Synthetic finding '.$story.'-'.$j.'; no actual risk assessment.',
                        'technical_details' => 'Benchmark fixture',
                        'probability' => $p, 'impact' => $impact,
                        'risk_score' => $score, 'severity' => $severity,
                        'scoring_evidence' => 'Synthetic test values',
                        'review_status' => $j % 2 ? 'pending' : 'approved',
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                DB::table('risk_findings')->insert($batch);
            }
        });

        $this->info('Seeded exactly 1000 Risk Findings, 200 User Stories and five readers in '.$database);
        $this->line('Users: us44_reader_1 ... us44_reader_5. Password: as supplied. Never use these in production.');
        return self::SUCCESS;
    }
}
