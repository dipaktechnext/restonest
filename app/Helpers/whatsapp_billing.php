<?php

use App\Services\Whatsapp\WhatsappBillingService;
use Illuminate\Http\Client\Response;

if (! function_exists('send_whatsapp_bill')) {
    function send_whatsapp_bill(int $customerId, string $invoiceNumber): Response
    {
        return app(WhatsappBillingService::class)->sendBill($customerId, $invoiceNumber);
    }
}
