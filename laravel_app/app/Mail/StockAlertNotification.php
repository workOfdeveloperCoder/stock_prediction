<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Stock;

class StockAlertNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $userName;
    public $stock;
    public $signal;

    public function __construct($userName, Stock $stock, $signal)
    {
        $this->userName = $userName;
        $this->stock = $stock;
        $this->signal = $signal;
    }

    public function build()
    {
        return $this->subject("AI Alert: {$this->stock->name} ({$this->stock->symbol})")
                    ->markdown('emails.stock_alert');
    }
}
