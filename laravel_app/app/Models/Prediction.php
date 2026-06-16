<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_id',
        'prediction_date',
        'signal',
        'confidence',
        'xgboost_score',
        'lstm_score',
        'sentiment_score',
        'macro_score',
        'explanation'
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class);
    }
}
