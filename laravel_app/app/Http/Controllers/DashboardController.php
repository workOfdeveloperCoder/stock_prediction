<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stock;
use App\Models\Prediction;
use App\Models\NewsSentiment;
use App\Models\Watchlist;
use App\Models\Alert;
use App\Models\MacroData;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        if (request()->has('run_sync')) {
            \Illuminate\Support\Facades\Artisan::call('prediction:sync');
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'success']);
            }
        }

        // For simplicity in this application, we automatically log in or assume user ID 1
        $userId = 1;

        // Get all stocks and their latest predictions
        $stocks = Stock::with(['predictions' => function ($query) {
            $query->orderBy('prediction_date', 'desc');
        }])->get();

        // Separate stocks and mutual funds
        $psxStocks = $stocks->filter(fn($s) => $s->type === 'stock');
        $funds = $stocks->filter(fn($s) => $s->type === 'mutual_fund');

        // Watchlist status for stocks
        $watchlistIds = Watchlist::where('user_id', $userId)->pluck('stock_id')->toArray();

        // Get latest news sentiment feed
        $news = NewsSentiment::with('stock')
            ->orderBy('published_at', 'desc')
            ->limit(5)
            ->get();

        // Get latest alerts triggered
        $alerts = Alert::with('stock')
            ->where('user_id', $userId)
            ->orderBy('triggered_at', 'desc')
            ->limit(5)
            ->get();

        // Get latest macro data
        $macro = MacroData::orderBy('date', 'desc')->first();

        // Prepare UI summaries
        return view('dashboard', compact(
            'psxStocks',
            'funds',
            'watchlistIds',
            'news',
            'alerts',
            'macro'
        ));
    }
}
