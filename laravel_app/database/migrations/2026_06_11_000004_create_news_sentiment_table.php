<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNewsSentimentTable extends Migration
{
    public function up()
    {
        Schema::create('news_sentiment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('source');
            $table->string('url')->nullable();
            $table->dateTime('published_at');
            $table->float('sentiment_score'); // -1.0 to 1.0
            $table->string('sentiment_label'); // positive, negative, neutral
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('news_sentiment');
    }
}
