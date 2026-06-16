<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class SyncHistoricalDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $fromDate;
    protected $toDate;

    /**
     * Create a new job instance.
     */
    public function __construct($fromDate, $toDate)
    {
        $this->fromDate = $fromDate;
        $this->toDate = $toDate;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        Log::info("Job: Starting historical data sync from {$this->fromDate} to {$this->toDate}");
        
        try {
            $exitCode = Artisan::call('prediction:sync', [
                '--from-date' => $this->fromDate,
                '--to-date' => $this->toDate
            ]);
            
            $output = Artisan::output();
            
            Log::info("Job: Historical sync completed with exit code {$exitCode}");
            Log::info("Job Output: {$output}");
        } catch (\Exception $e) {
            Log::error("Job: Historical sync error: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception)
    {
        Log::error("Job failed: {$exception->getMessage()}");
    }
}
