<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stock;
use App\Models\Prediction;
use App\Models\StockData;
use App\Models\NewsSentiment;
use App\Models\Watchlist;
use Carbon\Carbon;

class StockController extends Controller
{
    public function show($symbol)
    {
        $userId = 1; // Default session user ID
        
        $stock = Stock::where('symbol', $symbol)->firstOrFail();
        
        // Latest prediction
        $prediction = Prediction::where('stock_id', $stock->id)
            ->orderBy('prediction_date', 'desc')
            ->first();
            
        // Historical price series (last 30 days)
        $endDate = now();
        $startDate = now()->subDays(32);

        $history = StockData::where('stock_id', $stock->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date', 'asc')
            ->get();

        // Current price (latest from history)
        $currentPrice = $history->isNotEmpty() ? $history->last()->close : null;
        $currentDate = $history->isNotEmpty() ? $history->last()->date : null;
        $priceChange = null;
        if ($history->count() >= 2) {
            $previous = $history[$history->count() - 2]->close;
            $priceChange = $currentPrice - $previous;
        }
            
        // News sentiments related to this stock
        $news = NewsSentiment::where('stock_id', $stock->id)
            ->orderBy('published_at', 'desc')
            ->limit(10)
            ->get();
            
        $isWatched = Watchlist::where('user_id', $userId)
            ->where('stock_id', $stock->id)
            ->exists();
            
        return view('stock_detail', compact('stock', 'prediction', 'history', 'news', 'isWatched', 'currentPrice', 'currentDate', 'priceChange'));
    }
}
