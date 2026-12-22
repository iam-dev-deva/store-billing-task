<?php

namespace App\Services;

use App\Models\Order;
use Dompdf\Dompdf;

class ReceiptPdf
{
    public function render(Order $order): string
    {
        $order->loadMissing('customer', 'items.product');
        $pdf = new Dompdf();
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('receipt-document', compact('order'))->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }
}
