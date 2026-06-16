<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMacroDataTable extends Migration
{
    public function up()
    {
        Schema::create('macro_data', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->decimal('usd_pkr', 10, 4)->nullable();
            $table->decimal('oil_price', 10, 4)->nullable();
            $table->decimal('gold_price', 10, 4)->nullable();
            $table->decimal('global_market_index', 15, 4)->nullable(); // e.g. S&P 500
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('macro_data');
    }
}
