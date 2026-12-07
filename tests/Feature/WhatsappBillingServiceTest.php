<?php

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Settings;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('sends the matching customer invoice total using the active tenant credentials', function () {
    Http::preventStrayRequests();

    $tenant = Tenant::create(['name' => 'Billing Test Restaurant']);

    try {
        $invoice = $tenant->run(function (): array {
            $customer = Customer::query()->create([
                'name' => 'Billing Customer',
                'phone' => '9876543210',
            ]);
            $cart = Cart::query()->create([
                'customer_id' => $customer->id,
                'total' => '845.50',
                'status' => Cart::STATUS_ORDERED,
            ]);
            Order::query()->create([
                'cart_id' => $cart->id,
                'InvoiceNumber' => 'INV-1001',
            ]);
            Settings::query()->create([
                'business_name' => 'Billing Test Restaurant',
                'business_email' => 'billing@example.test',
                'bearer_token' => 'test-whatsapp-api-token',
            ]);

            return ['customer_id' => (int) $customer->getKey()];
        });

        Http::fake([
            'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['sent' => true], 200),
        ]);

        $response = $tenant->run(fn () => send_whatsapp_bill($invoice['customer_id'], 'INV-1001'));

        expect($response->status())->toBe(200);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://whatsappapi-api.onrender.com/api/v1/messages/send'
            && $request->hasHeader('Authorization', 'Bearer test-whatsapp-api-token')
            && $request->hasHeader('X-Tenant-ID', (string) $tenant->getTenantKey())
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->data() === [
                'to' => '919876543210',
                'messageType' => 'text',
                'content' => 'Here is eBill of Rs.845.50 at Billing Test Restaurant - Restonest',
            ]);
    } finally {
        $tenant->delete();
    }
});

it('does not send an invoice to a customer who does not own it', function () {
    Http::preventStrayRequests();

    $tenant = Tenant::create(['name' => 'Billing Isolation Restaurant']);

    try {
        $customerIds = $tenant->run(function (): array {
            $invoiceCustomer = Customer::query()->create([
                'name' => 'Invoice Customer',
                'phone' => '919876543210',
            ]);
            $otherCustomer = Customer::query()->create([
                'name' => 'Other Customer',
                'phone' => '919876543211',
            ]);
            $cart = Cart::query()->create([
                'customer_id' => $invoiceCustomer->id,
                'total' => '100.00',
                'status' => Cart::STATUS_ORDERED,
            ]);
            Order::query()->create([
                'cart_id' => $cart->id,
                'InvoiceNumber' => 'INV-1002',
            ]);
            Settings::query()->create([
                'business_name' => 'Billing Isolation Restaurant',
                'business_email' => 'billing-isolation@example.test',
                'bearer_token' => 'test-whatsapp-api-token',
            ]);

            return [
                'invoice_customer_id' => (int) $invoiceCustomer->getKey(),
                'other_customer_id' => (int) $otherCustomer->getKey(),
            ];
        });

        Http::fake([
            'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['sent' => true], 200),
        ]);

        expect(fn () => $tenant->run(fn () => send_whatsapp_bill($customerIds['other_customer_id'], 'INV-1002')))
            ->toThrow(ModelNotFoundException::class);

        Http::assertSentCount(0);
    } finally {
        $tenant->delete();
    }
});
