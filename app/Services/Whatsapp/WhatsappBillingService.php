<?php

namespace App\Services\Whatsapp;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use LogicException;

class WhatsappBillingService
{
    private const API_URL = 'https://whatsappapi-api.onrender.com/api/v1/messages/send';

    public function sendBill(int $customerId, string $invoiceNumber): Response
    {
        $billingDetails = $this->billingDetails($customerId, $invoiceNumber);

        return $this->sendMessage($billingDetails, [
            'to' => $billingDetails['phone'],
            'messageType' => 'text',
            'content' => $this->messageContent($billingDetails),
        ]);
    }

    public function sendBillDocument(int $customerId, string $invoiceNumber, string $fileName): Response
    {
        $billingDetails = $this->billingDetails($customerId, $invoiceNumber);
        $pdfContents = Storage::disk('public')->get($fileName);

        if (! str_starts_with($pdfContents, '%PDF-')) {
            throw new LogicException('The invoice attachment is not a valid PDF.');
        }

        return $this->sendMessage($billingDetails, [
            'to' => $billingDetails['phone'],
            'messageType' => 'document',
            'content' => $this->messageContent($billingDetails),
            'attachment' => [
                'fileName' => $fileName,
                'mimeType' => 'application/pdf',
                'dataBase64' => 'data:application/pdf;base64,'.base64_encode($pdfContents),
            ],
        ]);
    }

    /**
     * @return array{phone: string, total: string, business_name: string, bearer_token: string, tenant_id: string}
     */
    private function billingDetails(int $customerId, string $invoiceNumber): array
    {
        $tenant = tenant();

        if (! $tenant) {
            throw new LogicException('WhatsApp billing requires an active tenant context.');
        }

        $order = Order::on('tenant')
            ->where('InvoiceNumber', $invoiceNumber)
            ->whereHas('cart', fn (Builder $query) => $query->where('customer_id', $customerId))
            ->firstOrFail();
        $customer = Customer::on('tenant')->withTrashed()->findOrFail($customerId);

        $settings = Settings::on('tenant')->firstOrFail();
        $bearerToken = $settings->bearer_token;

        if (! is_string($bearerToken) || trim($bearerToken) === '') {
            throw new LogicException('WhatsApp billing API credentials are missing from tenant settings.');
        }

        return [
            'phone' => $this->phoneWithIndianCountryCode((string) $customer->phone),
            'total' => (string) $order->cart->total,
            'business_name' => (string) $settings->business_name,
            'bearer_token' => $bearerToken,
            'tenant_id' => (string) $tenant->getTenantKey(),
        ];
    }

    /**
     * @param  array{phone: string, total: string, business_name: string, bearer_token: string, tenant_id: string}  $billingDetails
     * @param  array<string, mixed>  $payload
     */
    private function sendMessage(array $billingDetails, array $payload): Response
    {
        return Http::withToken($billingDetails['bearer_token'])
            ->withHeaders([
                // 'X-Tenant-ID' => $billingDetails['tenant_id'],
                'X-Tenant-ID' => $billingDetails['tenant_id'],
                'Content-Type' => 'application/json',
            ])
            ->acceptJson()
            ->timeout(30)
            ->post(self::API_URL, $payload)
            ->throw();
    }

    /**
     * @param  array{phone: string, total: string, business_name: string, bearer_token: string, tenant_id: string}  $billingDetails
     */
    private function messageContent(array $billingDetails): string
    {
        return "Here is eBill of Rs.{$billingDetails['total']} at {$billingDetails['business_name']} - Restonest";
    }

    private function phoneWithIndianCountryCode(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (! is_string($digits) || $digits === '') {
            throw new LogicException('The customer phone number is missing or invalid.');
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            return $digits;
        }

        return '91'.$digits;
    }
}
