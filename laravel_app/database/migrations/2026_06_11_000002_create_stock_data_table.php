<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStockDataTable extends Migration
{
    public function up()
    {
        Schema::create('stock_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->decimal('open', 15, 4);
            $table->decimal('high', 15, 4);
            $table->decimal('low', 15, 4);
            $table->decimal('close', 15, 4);
            $table->bigInteger('volume')->default(0);
            $table->decimal('adj_close', 15, 4);
            $table->timestamps();

            $table->unique(['stock_id', 'date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('stock_data');
    }
}
