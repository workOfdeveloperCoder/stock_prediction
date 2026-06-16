<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MacroData extends Model
{
    use HasFactory;

    protected $table = 'macro_data';

    protected $fillable = [
        'date',
        'usd_pkr',
        'oil_price',
        'gold_price',
        'global_market_index'
    ];
}
