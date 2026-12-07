<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateAndSendOrderInvoice;
use App\Models\Order;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class WhatsappBillingController extends Controller
{
    use ApiResponse;

    public function sendTestMessage(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'customer_id' => ['required', 'integer', 'min:1'],
            'invoiceNumber' => ['required', 'string', 'max:255'],
        ]);

        try {
            $providerResponse = send_whatsapp_bill(
                (int) $attributes['customer_id'],
                $attributes['invoiceNumber'],
            );
        } catch (ConnectionException|RequestException $exception) {
            $errors = $exception instanceof RequestException
                ? ['provider_status' => $exception->response->status()]
                : null;

            return $this->errorResponse(
                'WhatsApp billing provider request failed.',
                Response::HTTP_BAD_GATEWAY,
                $errors,
            );
        }

        return $this->successResponse(
            ['provider_status' => $providerResponse->status()],
            Response::HTTP_OK,
            'WhatsApp billing message sent successfully.',
        );
    }

    public function dispatchInvoiceTest(Request $request): JsonResponse
    {
        $attributes = $request->validate([
            'customer_id' => ['required', 'integer', 'min:1'],
            'invoiceNumber' => ['required', 'string', 'max:255'],
        ]);

        $order = Order::on('tenant')
            ->where('InvoiceNumber', $attributes['invoiceNumber'])
            ->whereHas('cart', fn (Builder $query) => $query->where('customer_id', (int) $attributes['customer_id']))
            ->first();

        if (! $order) {
            return $this->errorResponse(
                'Order not found for the provided customer and invoice.',
                Response::HTTP_NOT_FOUND,
            );
        }

        $dispatchId = (string) Str::uuid();

        GenerateAndSendOrderInvoice::dispatch(
            (string) tenant()->getTenantKey(),
            (int) $order->getKey(),
            $dispatchId,
        );

        return $this->successResponse([
            'order_id' => (int) $order->getKey(),
            'invoiceNumber' => $order->InvoiceNumber,
            'customer_id' => (int) $attributes['customer_id'],
            'dispatch_id' => $dispatchId,
            'status' => 'queued',
        ], Response::HTTP_ACCEPTED, 'Invoice generation and WhatsApp delivery queued.');
    }
}
