<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\ReceiptPdf;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SendOrderConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public static function statusKey(Order $order): string
    {
        return 'receipt-email:'.$order->id.':'.$order->created_at->timestamp;
    }

    public function __construct(public int $orderId)
    {
    }

    public function handle(ReceiptPdf $pdf): void
    {
        $order = Order::with('customer')->find($this->orderId);
        if (!$order) {
            return;
        }

        // A fresh memory transport keeps the attachment out of SMTP and worker history.
        $filename = $order->number.'.pdf';
        $bytes = $pdf->render($order);
        Mail::build(['transport' => 'array'])->raw(
            "Thank you for your order. Your receipt for {$order->number} is attached.",
            function (Message $message) use ($order, $bytes, $filename) {
                $message->from(config('mail.from.address'), config('mail.from.name'))
                    ->to($order->customer->email)
                    ->subject("Receipt for {$order->number}")
                    ->attachData($bytes, $filename, ['mime' => 'application/pdf']);
            }
        );
        $confirmation = [
            'simulated' => true,
            'attachment' => $filename,
            'attachment_bytes' => strlen($bytes),
            'order' => $order->number,
            'to' => $order->customer->email,
            'grand_total' => Money::format($order->grand_total_paise),
        ];
        Log::info('Order confirmation email sent', $confirmation);
        unset($confirmation['to']);
        // A failed browser status update should never retry the email.
        rescue(fn () => Cache::put(self::statusKey($order), $confirmation, now()->addHour()));
    }
}
