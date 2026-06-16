<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Watchlist;
use App\Models\Stock;

class WatchlistController extends Controller
{
    public function index()
    {
        $userId = 1;
        $watchlist = Watchlist::where('user_id', $userId)
            ->with(['stock.predictions' => function ($q) {
                $q->orderBy('prediction_date', 'desc');
            }])
            ->get();
            
        return view('watchlist', compact('watchlist'));
    }

    public function toggle(Request $request)
    {
        $userId = 1;
        $stockId = $request->input('stock_id');
        
        $stock = Stock::findOrFail($stockId);
        
        $exists = Watchlist::where('user_id', $userId)
            ->where('stock_id', $stockId)
            ->first();
            
        if ($exists) {
            $exists->delete();
            return response()->json(['watched' => false, 'message' => "Removed {$stock->symbol} from watchlist"]);
        } else {
            Watchlist::create([
                'user_id' => $userId,
                'stock_id' => $stockId
            ]);
            return response()->json(['watched' => true, 'message' => "Added {$stock->symbol} to watchlist"]);
        }
    }
}
