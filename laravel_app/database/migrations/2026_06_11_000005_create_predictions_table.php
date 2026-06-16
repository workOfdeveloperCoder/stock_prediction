<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePredictionsTable extends Migration
{
    public function up()
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->onDelete('cascade');
            $table->date('prediction_date');
            $table->string('signal'); // BUY, SELL, HOLD
            $table->float('confidence'); // 0.0 to 1.0
            $table->float('xgboost_score')->nullable();
            $table->float('lstm_score')->nullable();
            $table->float('sentiment_score')->nullable();
            $table->float('macro_score')->nullable();
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->unique(['stock_id', 'prediction_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('predictions');
    }
}
