<?php

use App\Jobs\GenerateAndSendOrderInvoice;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Settings;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('invokes WhatsApp billing for the authenticated tenant', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['sent' => true], 202),
    ]);

    $context = createWhatsappBillingApiContext();

    try {
        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/test', [
                'customer_id' => $context['customer_id'],
                'invoiceNumber' => $context['invoice_number'],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'WhatsApp billing message sent successfully.')
            ->assertJsonPath('data.provider_status', 202);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('X-Tenant-ID', (string) $context['tenant']->getTenantKey())
            && $request['to'] === '919876543210'
            && $request['content'] === 'Here is eBill of Rs.845.50 at Billing API Test Restaurant - Restonest');

        expect(tenancy()->initialized)->toBeFalse();
    } finally {
        $context['tenant']->delete();
    }
});

it('requires authentication before sending a WhatsApp billing test message', function () {
    Http::preventStrayRequests();

    $this->postJson('/api/whatsapp-billing/test', [
        'customer_id' => 1,
        'invoiceNumber' => 'INV-API-1',
    ])->assertUnauthorized();

    Http::assertSentCount(0);
});

it('validates required WhatsApp billing test inputs without sending a message', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['sent' => true], 202),
    ]);

    $context = createWhatsappBillingApiContext();

    try {
        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/test', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id', 'invoiceNumber'])
            ->assertJsonPath('errors.customer_id.0', 'The customer id field is required.')
            ->assertJsonPath('errors.invoiceNumber.0', 'The invoice number field is required.');

        Http::assertSentCount(0);
    } finally {
        $context['tenant']->delete();
    }
});

it('returns 502 when the WhatsApp provider rejects the test message', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['error' => 'Unavailable'], 503),
    ]);

    $context = createWhatsappBillingApiContext();

    try {
        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/test', [
                'customer_id' => $context['customer_id'],
                'invoiceNumber' => $context['invoice_number'],
            ])
            ->assertStatus(502)
            ->assertJsonPath('message', 'WhatsApp billing provider request failed.')
            ->assertJsonPath('errors.provider_status', 503);
    } finally {
        $context['tenant']->delete();
    }
});

it('queues invoice delivery for a matching tenant order and customer', function () {
    Http::preventStrayRequests();
    $context = createWhatsappBillingApiContext();
    Http::fake([
        'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['sent' => true], 202),
    ]);
    Queue::fake([GenerateAndSendOrderInvoice::class]);

    try {
        $orderId = $context['tenant']->run(fn (): int => (int) Order::query()
            ->where('InvoiceNumber', $context['invoice_number'])
            ->value('id'));

        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/invoice-test', [
                'customer_id' => $context['customer_id'],
                'invoiceNumber' => $context['invoice_number'],
            ])
            ->assertAccepted()
            ->assertJsonPath('message', 'Invoice generation and WhatsApp delivery queued.')
            ->assertJsonPath('data.order_id', $orderId)
            ->assertJsonPath('data.invoiceNumber', $context['invoice_number'])
            ->assertJsonPath('data.customer_id', $context['customer_id'])
            ->assertJsonPath('data.status', 'queued');

        Queue::assertPushed(
            GenerateAndSendOrderInvoice::class,
            fn (GenerateAndSendOrderInvoice $job): bool => $job->tenantId === (string) $context['tenant']->getTenantKey()
                && $job->orderId === $orderId
                && $job->dispatchId !== null,
        );

        Http::assertSentCount(0);
    } finally {
        $context['tenant']->delete();
    }
});

it('persists invoice test jobs to the database queue when the default queue is synchronous', function () {
    Http::preventStrayRequests();

    config([
        'queue.default' => 'sync',
        'queue.connections.database.connection' => 'sqlite',
    ]);

    $context = createWhatsappBillingApiContext();

    try {
        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/invoice-test', [
                'customer_id' => $context['customer_id'],
                'invoiceNumber' => $context['invoice_number'],
            ])
            ->assertAccepted()
            ->assertJsonPath('data.status', 'queued');

        $queuedJob = DB::connection('sqlite')
            ->table('jobs')
            ->where('payload', 'like', '%GenerateAndSendOrderInvoice%')
            ->first();

        expect($queuedJob)->not->toBeNull()
            ->and($queuedJob->queue)->toBe('default');
    } finally {
        $context['tenant']->delete();
    }
});

it('queues separate invoice test requests for the same order', function () {
    Http::preventStrayRequests();

    $context = createWhatsappBillingApiContext();
    Queue::fake([GenerateAndSendOrderInvoice::class]);

    try {
        $payload = [
            'customer_id' => $context['customer_id'],
            'invoiceNumber' => $context['invoice_number'],
        ];

        $firstResponse = $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/invoice-test', $payload)
            ->assertAccepted();
        $secondResponse = $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/invoice-test', $payload)
            ->assertAccepted();

        $firstDispatchId = $firstResponse->json('data.dispatch_id');
        $secondDispatchId = $secondResponse->json('data.dispatch_id');

        expect($firstDispatchId)->not->toBe($secondDispatchId);

        Queue::assertPushed(GenerateAndSendOrderInvoice::class, 2);
    } finally {
        $context['tenant']->delete();
    }
});

it('rejects invoice-test requests for an unrelated customer and validates required inputs', function () {
    $context = createWhatsappBillingApiContext();
    Queue::fake([GenerateAndSendOrderInvoice::class]);

    try {
        $otherCustomerId = $context['tenant']->run(fn (): int => (int) Customer::query()->create([
            'name' => 'Unrelated API Customer',
            'phone' => '919876543211',
        ])->getKey());

        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/invoice-test', [
                'customer_id' => $otherCustomerId,
                'invoiceNumber' => $context['invoice_number'],
            ])
            ->assertNotFound()
            ->assertJsonPath('message', 'Order not found for the provided customer and invoice.');

        $this->withToken($context['token'])
            ->postJson('/api/whatsapp-billing/invoice-test', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id', 'invoiceNumber']);

        Queue::assertNothingPushed();
    } finally {
        $context['tenant']->delete();
    }
});

/**
 * @return array{tenant: Tenant, token: string, customer_id: int, invoice_number: string}
 */
function createWhatsappBillingApiContext(): array
{
    $tenant = Tenant::create(['name' => 'Billing API Test Restaurant']);
    attachDefaultTestSubscriptionToTenant($tenant);
    $user = User::factory()->create();
    $tenant->users()->attach($user);
    $token = $user->createToken('whatsapp-billing-test', [
        '*',
        'tenant:'.$tenant->id,
    ])->plainTextToken;

    $customerId = $tenant->run(function (): int {
        $customer = Customer::query()->create([
            'name' => 'Billing API Customer',
            'phone' => '919876543210',
        ]);
        $cart = Cart::query()->create([
            'customer_id' => $customer->id,
            'total' => '845.50',
            'status' => Cart::STATUS_ORDERED,
        ]);
        Order::query()->create([
            'cart_id' => $cart->id,
            'InvoiceNumber' => 'INV-API-1',
        ]);
        Settings::query()->create([
            'business_name' => 'Billing API Test Restaurant',
            'business_email' => 'billing-api@example.test',
            'bearer_token' => 'test-whatsapp-api-token',
        ]);

        return (int) $customer->getKey();
    });

    return [
        'tenant' => $tenant,
        'token' => $token,
        'customer_id' => $customerId,
        'invoice_number' => 'INV-API-1',
    ];
}
