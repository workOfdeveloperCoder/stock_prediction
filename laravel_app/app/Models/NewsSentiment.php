<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsSentiment extends Model
{
    use HasFactory;

    protected $table = 'news_sentiment';

    protected $fillable = [
        'stock_id',
        'title',
        'source',
        'url',
        'published_at',
        'sentiment_score',
        'sentiment_label'
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class);
    }
}
