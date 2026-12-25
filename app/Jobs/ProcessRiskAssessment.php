<?php

namespace App\Jobs;

use App\Models\RiskAssessment;
use App\Services\AI\RiskAssessmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class ProcessRiskAssessment implements ShouldQueue
{
    use Queueable;

    /**
     * Allow retries when the assessment lock is busy.
     *
     * Actual AI failures are limited separately
     * through maxExceptions.
     */
    public int $tries = 60;

    /**
     * Fail the job after the first unhandled exception.
     *
     * AI HTTP retries are already handled by the providers.
     */
    public int $maxExceptions = 1;

    /**
     * Maximum worker execution time in seconds.
     */
    public int $timeout = 210;

    /**
     * Mark the job as failed when its worker timeout is enforced.
     */
    public bool $failOnTimeout = true;

    /**
     * Lock duration must exceed the expected job execution time.
     */
    private const LOCK_SECONDS = 230;

    /**
     * Delay before retrying when another worker owns the lock.
     */
    private const LOCK_RETRY_SECONDS = 5;

    public function __construct(
        public readonly int $assessmentId
    ) {
    }

    /**
     * Process an assessment only when its lock is available.
     */
    public function handle(
        RiskAssessmentService $riskAssessmentService
    ): void {
        $lock = Cache::lock(
            "risk-assessment:{$this->assessmentId}",
            self::LOCK_SECONDS
        );

        // Another worker is currently processing this assessment.
        // Return the job to the queue instead of completing it.
        if (! $lock->get()) {
            $this->release(self::LOCK_RETRY_SECONDS);

            return;
        }

        try {
            $assessment = RiskAssessment::findOrFail(
                $this->assessmentId
            );

            // Do not rerun completed or failed assessments.
            if ($assessment->status !== 'processing') {
                return;
            }

            $riskAssessmentService->processAssessment(
                $assessment
            );
        } finally {
            // Always release the lock owned by this worker.
            $lock->release();
        }
    }

    /**
     * Mark the assessment as failed when the queue job fails.
     */
    public function failed(?\Throwable $exception): void
    {
        RiskAssessment::query()
            ->whereKey($this->assessmentId)
            ->where('status', 'processing')
            ->update([
                'status' => 'failed',
            ]);
    }
}
