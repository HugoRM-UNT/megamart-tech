<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public $sale;
    public $path;
    public $receiptNumber;

    public function __construct($sale, $path, $receiptNumber)
    {
        $this->sale = $sale;
        $this->path = $path;
        $this->receiptNumber = $receiptNumber;
    }

    public function build()
    {
        return $this->subject('Tu boleta de MegaMartTech - ' . $this->receiptNumber)
            ->view('emails.receipt')
            ->attach($this->path, [
                'as' => $this->receiptNumber . '.pdf',
                'mime' => 'application/pdf',
            ]);
    }
}
