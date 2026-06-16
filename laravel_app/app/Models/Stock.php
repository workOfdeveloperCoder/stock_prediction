<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = ['symbol', 'name', 'type'];

    public function data()
    {
        return $this->hasMany(StockData::class);
    }

    public function predictions()
    {
        return $this->hasMany(Prediction::class);
    }

    public function sentiments()
    {
        return $this->hasMany(NewsSentiment::class);
    }

    public function watchlists()
    {
        return $this->hasMany(Watchlist::class);
    }
}
