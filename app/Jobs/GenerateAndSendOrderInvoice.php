<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Settings;
use App\Services\Whatsapp\WhatsappBillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GenerateAndSendOrderInvoice implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public int $uniqueFor = 3600;

    public array $backoff = [30, 120];

    public function __construct(
        public string $tenantId,
        public int $orderId,
        public ?string $dispatchId = null,
    ) {
        $this->onConnection('database');
    }

    public function uniqueId(): string
    {
        $uniqueId = "{$this->tenantId}:{$this->orderId}";

        return $this->dispatchId
            ? "{$uniqueId}:{$this->dispatchId}"
            : $uniqueId;
    }

    public function handle(WhatsappBillingService $whatsappBillingService): void
    {
        $tenant = tenant();

        if (! $tenant || (string) $tenant->getTenantKey() !== $this->tenantId) {
            throw new RuntimeException('Invoice delivery requires its dispatching tenant context.');
        }

        $deliveryMarker = "invoice-deliveries/{$this->orderId}.sent";
        $localDisk = Storage::disk('local');

        $order = Order::on('tenant')
            ->with([
                'cart',
                'cart.table',
                'cart.items.addons',
                'payments',
            ])
            ->findOrFail($this->orderId);
        $cart = $order->cart;

        if (! $cart) {
            throw new RuntimeException('The order does not have an associated cart.');
        }

        $customer = $cart->customer_id
            ? Customer::on('tenant')->withTrashed()->find($cart->customer_id)
            : null;
        $cart->setRelation('customer', $customer);

        $settings = Settings::on('tenant')->firstOrFail();
        $fileName = $this->invoiceFileName((string) $order->InvoiceNumber);
        $publicDisk = Storage::disk('public');

        if ($localDisk->exists($deliveryMarker)) {
            if ($publicDisk->exists($fileName) && ! $publicDisk->delete($fileName)) {
                throw new RuntimeException('The delivered invoice PDF could not be deleted from public storage.');
            }

            if (! $localDisk->delete($deliveryMarker)) {
                throw new RuntimeException('The invoice delivery marker could not be deleted from local storage.');
            }

            return;
        }

        $pdfContents = Pdf::loadView('bill.index', [
            'order' => $order,
            'settings' => $settings,
            'businessLogoDataUri' => $this->businessLogoDataUri($settings),
        ])->setPaper([0, 0, 226.77, 566.93])->output();

        if (! str_starts_with($pdfContents, '%PDF-')) {
            throw new RuntimeException('Invoice PDF generation did not return a valid PDF.');
        }

        if (! $publicDisk->put($fileName, $pdfContents)) {
            throw new RuntimeException('The invoice PDF could not be saved to public storage.');
        }

        if (! $settings->ebill_sent_whatsapp) {
            return;
        }

        if (! $customer || ! is_string($customer->phone) || trim($customer->phone) === '') {
            Log::warning('Invoice PDF generated, but WhatsApp delivery was skipped because the order has no customer phone.', [
                'tenant_id' => $this->tenantId,
                'order_id' => $this->orderId,
                'customer_id' => $cart->customer_id,
            ]);

            return;
        }

        try {
            $whatsappBillingService->sendBillDocument(
                (int) $customer->getKey(),
                (string) $order->InvoiceNumber,
                $fileName,
            );
        } catch (RequestException $exception) {
            if ($exception->response->clientError() && $exception->response->status() !== 429) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }

        if (! $localDisk->put($deliveryMarker, now()->toIso8601String())) {
            throw new RuntimeException('The invoice delivery marker could not be saved.');
        }

        if ($publicDisk->exists($fileName) && ! $publicDisk->delete($fileName)) {
            throw new RuntimeException('The delivered invoice PDF could not be deleted from public storage.');
        }

        if (! $localDisk->delete($deliveryMarker)) {
            throw new RuntimeException('The invoice delivery marker could not be deleted from local storage.');
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Order invoice generation or WhatsApp delivery failed after retries.', [
            'tenant_id' => $this->tenantId,
            'order_id' => $this->orderId,
            'exception_class' => $exception ? $exception::class : null,
        ]);
    }

    private function invoiceFileName(string $invoiceNumber): string
    {
        $safeInvoiceNumber = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($invoiceNumber));

        if (! is_string($safeInvoiceNumber) || $safeInvoiceNumber === '' || $safeInvoiceNumber === '.' || $safeInvoiceNumber === '..') {
            throw new RuntimeException('The order invoice number cannot be used as a PDF filename.');
        }

        if ($safeInvoiceNumber !== $invoiceNumber) {
            $safeInvoiceNumber .= '-'.substr(hash('sha256', $invoiceNumber), 0, 8);
        }

        return $safeInvoiceNumber.'.pdf';
    }

    private function businessLogoDataUri(Settings $settings): ?string
    {
        if (! $this->isVisible($settings->show_business_logo) || ! is_string($settings->business_logo) || $settings->business_logo === '') {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($settings->business_logo)) {
            return null;
        }

        $mimeType = $disk->mimeType($settings->business_logo);
        $imageContents = $disk->get($settings->business_logo);

        if (! is_string($mimeType) || ! str_starts_with($mimeType, 'image/') || ! is_string($imageContents)) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($imageContents);
    }

    private function isVisible(mixed $value): bool
    {
        return $value === true
            || $value === 1
            || in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'active'], true);
    }
}
