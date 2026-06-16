<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Stock;
use App\Jobs\SyncHistoricalDataJob;

class SyncController extends Controller
{
    public function syncHistorical(Request $request)
    {
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        
        // Validate dates if provided
        if ($fromDate && !$this->isValidDate($fromDate)) {
            return response()->json(['error' => 'Invalid from_date format (use YYYY-MM-DD)'], 400);
        }
        if ($toDate && !$this->isValidDate($toDate)) {
            return response()->json(['error' => 'Invalid to_date format (use YYYY-MM-DD)'], 400);
        }
        
        // Default dates if not provided
        if (!$fromDate) {
            $fromDate = now()->subYear()->toDateString();
        }
        if (!$toDate) {
            $toDate = now()->toDateString();
        }
        
        try {
            Log::info("API: Queuing historical data sync from {$fromDate} to {$toDate}");
            
            $stockCount = Stock::count();
            if ($stockCount === 0) {
                return response()->json(['error' => 'No stocks in database'], 404);
            }
            
            // Dispatch job to queue (runs in background)
            SyncHistoricalDataJob::dispatch($fromDate, $toDate);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Historical data sync queued for background processing',
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'stocks_in_db' => $stockCount,
                'note' => 'Check logs for sync progress: laravel_app/storage/logs/laravel.log'
            ]);
        } catch (\Exception $e) {
            Log::error("Historical sync API error: {$e->getMessage()}");
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    private function isValidDate($date)
    {
        return (bool) strtotime($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    }
}
