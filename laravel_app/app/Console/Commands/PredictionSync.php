<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\StockAlertNotification;
use App\Models\Stock;
use App\Models\StockData;
use App\Models\Prediction;
use App\Models\NewsSentiment;
use App\Models\Alert;
use App\Models\Watchlist;
use Carbon\Carbon;

class PredictionSync extends Command
{
    protected $signature = 'prediction:sync {--from-date= : Start date in YYYY-MM-DD format} {--to-date= : End date in YYYY-MM-DD format} {--all-stocks : Fetch all stocks without date filter}';
    protected $description = 'Sync stock predictions and historical price data from Python FastAPI backend';

    private $apiUrl = 'http://127.0.0.1:8002';

    public function handle()
    {
        $fromDate = $this->option('from-date');
        $toDate = $this->option('to-date');
        $allStocks = $this->option('all-stocks');

        if ($fromDate || $toDate || $allStocks) {
            // Validate date format
            if ($fromDate && !$this->isValidDate($fromDate)) {
                $this->error("Invalid from-date format. Use YYYY-MM-DD format.");
                return 1;
            }
            if ($toDate && !$this->isValidDate($toDate)) {
                $this->error("Invalid to-date format. Use YYYY-MM-DD format.");
                return 1;
            }
            
            // Set default dates if not provided
            if (!$fromDate) {
                $fromDate = Carbon::now()->subYear()->toDateString();
            }
            if (!$toDate) {
                $toDate = Carbon::now()->toDateString();
            }
            
            $this->line("\n" . str_repeat("=", 60));
            $this->line("📊 HISTORICAL DATA SYNC");
            $this->line(str_repeat("=", 60));
            $this->line("From: " . $fromDate);
            $this->line("To:   " . $toDate);
            $this->line(str_repeat("=", 60) . "\n");
            
            $syncedCount = $this->syncHistoricalData($fromDate, $toDate);
            // dd($fromDate, $toDate);
            $this->line("\n" . str_repeat("=", 60));
            $this->line("✓ Historical data sync completed!");
            $this->line("Total stocks synced: " . $syncedCount);
            $this->line(str_repeat("=", 60) . "\n");
            return 0;
        }
        
        $this->info('Starting sync with Python AI Backend...');

        // 1. Fetch market summary
        try {
            $response = Http::get("{$this->apiUrl}/market-summary");
            if ($response->failed()) {
                Log::error("Failed to connect to FastAPI backend summary endpoint. Response: " . $response->body());
                $this->error('Failed to connect to FastAPI backend summary endpoint.');
                return 1;
            }

            $data = $response->json();
            Log::info("Fetched market summary data: ", $data);
            $predictions = $data['market'] ?? [];

            foreach ($predictions as $pred) {
                $symbol = $pred['symbol'];
                $stock = Stock::where('symbol', $symbol)->first();
                if (!$stock) continue;

                $this->info("Syncing prediction for {$symbol}...");

                // Save or update prediction
                $prediction = Prediction::updateOrCreate(
                    [
                        'stock_id' => $stock->id,
                        'prediction_date' => Carbon::today()->toDateString(),
                    ],
                    [
                        'signal' => $pred['signal'],
                        'confidence' => $pred['confidence'],
                        'sentiment_score' => $pred['sentiment_score'],
                        'explanation' => $pred['explanation'],
                    ]
                );

                // Check and trigger alerts
                $this->checkAndTriggerAlerts($stock, $pred['signal']);

                // 2. Fetch detailed predict endpoint to sync history and news
                $this->syncDetailedInfo($stock);
            }

            $this->info('Sync completed successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error("Error syncing predictions: {$e->getMessage()}");
            Log::error("Prediction Sync failed: {$e->getMessage()}");
            return 1;
        }
    }

    private function syncHistoricalData($fromDate, $toDate)
    {
        $stocks = Stock::all();
        $successCount = 0;
        $failedCount = 0;
        $totalRecords = 0;
        
        if ($stocks->isEmpty()) {
            $this->error("No stocks found in database.");
            return 0;
        }
        
        $this->line("Found " . $stocks->count() . " stocks to sync.\n");
        
        $progressBar = $this->output->createProgressBar($stocks->count());
        $progressBar->start();
        
        foreach ($stocks as $stock) {
            try {

                $response = Http::timeout(120)->get("{$this->apiUrl}/historical-data", [
                    'symbol' => $stock->symbol,
                    'from_date' => $fromDate,
                    'to_date' => $toDate
                ]);
        
                if ($response->failed()) {
                    Log::error("Failed to fetch historical data for {$stock->symbol}. Response: " . $response->body());
                    $failedCount++;
                    $progressBar->advance();
                    continue;
                }
                
                $data = $response->json();
                // dd($data);
                $priceHistory = $data['prices'] ?? [];
                Log::info("Fetched historical data for {$stock->symbol}. Records: ", $priceHistory);
                
                if (empty($priceHistory)) {
                    Log::warning("No historical data returned for {$stock->symbol} between {$fromDate} and {$toDate}.");
                    $failedCount++;
                    $progressBar->advance();
                    continue;
                }
                
                foreach ($priceHistory as $h) {
                    StockData::updateOrCreate(
                        [
                            'stock_id' => $stock->id,
                            'date' => $h['date'],
                        ],
                        [
                            'open' => $h['open'] ?? $h['close'],
                            'high' => $h['high'] ?? $h['close'],
                            'low' => $h['low'] ?? $h['close'],
                            'close' => $h['close'],
                            'adj_close' => $h['adj_close'] ?? $h['close'],
                            'volume' => $h['volume'] ?? 0
                        ]
                    );
                }
                
                $totalRecords += count($priceHistory);
                $successCount++;
                $progressBar->advance();
            } catch (\Exception $e) {
                Log::error("Error syncing historical data for {$stock->symbol}: {$e->getMessage()}");
                $failedCount++;
                $progressBar->advance();
            }
        }
        
        $progressBar->finish();
        
        $this->line("\n\n📈 Sync Summary:");
        $this->line("  ✓ Successful: " . $successCount . " stocks");
        $this->line("  ✗ Failed: " . $failedCount . " stocks");
        $this->line("  📊 Total records: " . $totalRecords);
        
        return $successCount;
    }
    
    private function isValidDate($date)
    {
        return (bool) strtotime($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    }

    private function checkAndTriggerAlerts(Stock $stock, $newSignal)
    {
        // Find users watching this stock
        $watchlists = Watchlist::where('stock_id', $stock->id)->get();

        foreach ($watchlists as $wl) {
            // Check if there is a recent alert for this stock with the same signal to avoid spamming
            $lastAlert = Alert::where('user_id', $wl->user_id)
                ->where('stock_id', $stock->id)
                ->orderBy('triggered_at', 'desc')
                ->first();

            if (!$lastAlert || $lastAlert->signal !== $newSignal) {
                $alert = Alert::create([
                    'user_id' => $wl->user_id,
                    'stock_id' => $stock->id,
                    'type' => 'email',
                    'signal' => $newSignal,
                    'triggered_at' => Carbon::now(),
                    'sent' => false
                ]);

                try {
                    Mail::to($wl->user->email)->send(new StockAlertNotification($wl->user->name, $stock, $newSignal));
                    $alert->update(['sent' => true]);
                    $this->line("Alert email sent to {$wl->user->email} for {$stock->symbol} ({$newSignal})");
                } catch (\Exception $e) {
                    Log::warning("Failed to send alert email to {$wl->user->email}: {$e->getMessage()}");
                    $this->line("Alert email failed to send for {$wl->user->email}: {$stock->symbol} ({$newSignal})");
                }
            }
        }
    }

    private function syncDetailedInfo(Stock $stock)
    {
        try {
            $response = Http::timeout(60)->get("{$this->apiUrl}/predict", ['symbol' => $stock->symbol]);
            if ($response->failed()) return;

            $data = $response->json();

            // Update scores in latest prediction
            Prediction::where('stock_id', $stock->id)
                ->where('prediction_date', Carbon::today()->toDateString())
                ->updateOrCreate([
                    'xgboost_score' => $data['models']['xgboost'] ?? null,
                    'lstm_score' => $data['models']['lstm'] ?? null,
                    'sentiment_score' => $data['models']['sentiment'] ?? null,
                    'macro_score' => $data['models']['macro'] ?? null,
                ]);

            // Sync historical prices
            $history = $data['historical_prices'] ?? [];
            foreach ($history as $h) {
                StockData::updateOrCreate(
                    [
                        'stock_id' => $stock->id,
                        'date' => $h['date'],
                    ],
                    [
                        'close' => $h['close'],
                        'open' => $h['close'] * 0.99, // default estimates if not full
                        'high' => $h['close'] * 1.01,
                        'low' => $h['close'] * 0.98,
                        'adj_close' => $h['close'],
                        'volume' => 0
                    ]
                );
            }

            // Sync news sentiment items
            $news = $data['news'] ?? [];
            foreach ($news as $n) {
                // Determine label from sentiment score if available, or analyze
                $score = $data['models']['sentiment'] ?? 0.0;
                $label = $score > 0.15 ? 'positive' : ($score < -0.15 ? 'negative' : 'neutral');
                
                NewsSentiment::updateOrCreate(
                    [
                        'stock_id' => $stock->id,
                        'title' => $n['title'],
                    ],
                    [
                        'source' => $n['source'] ?? 'Google News',
                        'url' => $n['url'] ?? '#',
                        'published_at' => Carbon::parse($n['published_at'])->toDateTimeString(),
                        'sentiment_score' => $score,
                        'sentiment_label' => $label
                    ]
                );
            }

        } catch (\Exception $e) {
            Log::warning("Could not sync detailed history for {$stock->symbol}: {$e->getMessage()}");
        }
    }
}
