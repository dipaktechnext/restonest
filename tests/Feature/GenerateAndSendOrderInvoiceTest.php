<?php

use App\Jobs\GenerateAndSendOrderInvoice;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payments;
use App\Models\RestaurantTable;
use App\Models\Settings;
use App\Models\Tenant;
use App\Services\Api\Order\OrderService;
use App\Services\Whatsapp\WhatsappBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('dispatches invoice delivery only after an order is created successfully', function () {
    Queue::fake([GenerateAndSendOrderInvoice::class]);

    $tenant = Tenant::create(['name' => 'Order Dispatch Restaurant']);

    try {
        $orderId = $tenant->run(function (): int {
            $cart = Cart::query()->create([
                'subtotal' => '100.00',
                'total' => '100.00',
                'status' => Cart::STATUS_ACTIVE,
            ]);

            $order = app(OrderService::class)->create([
                'cart_id' => $cart->id,
                'InvoiceNumber' => 'INV-DISPATCH-1001',
            ]);

            expect($cart->fresh()->status)->toBe(Cart::STATUS_ORDERED);

            return (int) $order->getKey();
        });

        Queue::assertPushed(
            GenerateAndSendOrderInvoice::class,
            fn (GenerateAndSendOrderInvoice $job): bool => $job->tenantId === (string) $tenant->getTenantKey()
                && $job->orderId === $orderId,
        );
    } finally {
        $tenant->delete();
    }
});

it('generates a tenant invoice PDF and sends it as a WhatsApp document only once', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::sequence()
            ->push(['sent' => false], 500)
            ->push(['sent' => true], 200),
    ]);

    $tenant = Tenant::create(['name' => 'Invoice Delivery Restaurant']);

    try {
        $tenant->run(function () use ($tenant): void {
            Storage::fake('public');
            Storage::fake('local');

            $customer = Customer::query()->create([
                'name' => 'Invoice Customer',
                'phone' => '919876543210',
            ]);
            $table = RestaurantTable::query()->create([
                'table_number' => '5',
                'name' => 'Window Side',
            ]);
            $categoryId = DB::connection('tenant')
                ->table('categories')
                ->insertGetId(['name' => 'Burgers', 'type' => 'BOTH']);
            $menu = Menu::query()->create([
                'category_id' => $categoryId,
                'name' => 'Veg Burger',
                'price' => '120.00',
                'type' => Menu::TYPE_VEG,
            ]);
            $secondMenu = Menu::query()->create([
                'category_id' => $categoryId,
                'name' => 'French Fries',
                'price' => '30.00',
                'type' => Menu::TYPE_VEG,
            ]);
            $cart = Cart::query()->create([
                'order_type' => Cart::TYPE_DINE_IN,
                'table_id' => $table->id,
                'customer_id' => $customer->id,
                'subtotal' => '180.00',
                'tax_percent' => '5.00',
                'tax_amount' => '9.00',
                'discount_type' => Cart::DISCOUNT_FLAT,
                'discount_amount' => '0.00',
                'total' => '189.00',
                'status' => Cart::STATUS_ORDERED,
            ]);
            CartItem::query()->create([
                'cart_id' => $cart->id,
                'menu_id' => $menu->id,
                'menu_name' => 'Veg Burger',
                'base_price' => '120.00',
                'unit_price' => '120.00',
                'quantity' => 1,
                'addons_total' => '0.00',
                'line_total' => '120.00',
                'notes' => 'No onion',
            ]);
            CartItem::query()->create([
                'cart_id' => $cart->id,
                'menu_id' => $secondMenu->id,
                'menu_name' => 'French Fries',
                'base_price' => '30.00',
                'unit_price' => '30.00',
                'quantity' => 2,
                'addons_total' => '0.00',
                'line_total' => '60.00',
            ]);
            $order = Order::query()->create([
                'cart_id' => $cart->id,
                'InvoiceNumber' => 'INV-DELIVERY-1001',
            ]);
            Payments::query()->create([
                'order_id' => $order->id,
                'payment_method' => 'Cash',
                'amount' => '20.00',
                'status' => 'completed',
            ]);
            Payments::query()->create([
                'order_id' => $order->id,
                'payment_method' => 'Online',
                'amount' => '10.00',
                'status' => 'pending',
            ]);
            $settings = Settings::query()->create([
                'business_name' => 'Invoice Delivery Restaurant',
                'business_email' => 'invoice-delivery@example.test',
                'business_phone' => '+91 98765 43210',
                'business_address' => 'Restaurant Street',
                'business_gst' => 'GST-123',
                'business_hsn_code' => '996331',
                'show_business_name' => '0',
                'show_business_email' => '1',
                'show_business_phone' => '1',
                'show_business_address' => '1',
                'show_business_gst' => '1',
                'show_business_hsn_code' => '1',
                'bearer_token' => 'test-whatsapp-api-token',
                'ebill_sent_whatsapp' => true,
            ]);

            $viewHtml = view('bill.index', [
                'order' => $order->load(['cart.customer', 'cart.table', 'cart.items.addons', 'payments']),
                'settings' => $settings,
                'businessLogoDataUri' => null,
            ])->render();

            expect($viewHtml)
                ->toContain('INV-DELIVERY-1001')
                ->toContain('Invoice Delivery Restaurant')
                ->toContain('Veg Burger')
                ->toContain('French Fries')
                ->toContain('No onion')
                ->toContain('Payment details')
                ->toContain('₹189.00')
                ->toContain('size: 80mm 200mm');

            $customer->delete();

            $job = new GenerateAndSendOrderInvoice((string) $tenant->getTenantKey(), (int) $order->getKey());
            $service = app(WhatsappBillingService::class);

            expect(fn () => $job->handle($service))->toThrow(RequestException::class);

            expect(Storage::disk('local')->exists("invoice-deliveries/{$order->id}.sent"))->toBeFalse();

            $pdfPath = 'INV-DELIVERY-1001.pdf';
            $pdfContents = Storage::disk('public')->get($pdfPath);

            expect($pdfContents)->toStartWith('%PDF-');

            $job->handle($service);

            expect(Storage::disk('public')->exists($pdfPath))->toBeFalse();

            expect(Storage::disk('local')->exists("invoice-deliveries/{$order->id}.sent"))->toBeFalse();

            $walkInCart = Cart::query()->create([
                'subtotal' => '0.00',
                'total' => '0.00',
                'status' => Cart::STATUS_ORDERED,
            ]);
            $walkInOrder = Order::query()->create([
                'cart_id' => $walkInCart->id,
                'InvoiceNumber' => 'INV-NO-PHONE-1001',
            ]);

            (new GenerateAndSendOrderInvoice((string) $tenant->getTenantKey(), (int) $walkInOrder->getKey()))
                ->handle($service);

            Storage::disk('public')->assertExists('INV-NO-PHONE-1001.pdf');

            Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
                && $request->url() === 'https://whatsappapi-api.onrender.com/api/v1/messages/send'
                && $request->hasHeader('Authorization', 'Bearer test-whatsapp-api-token')
                && $request->hasHeader('X-Tenant-ID', (string) $tenant->getTenantKey())
                && $request->data()['to'] === '919876543210'
                && $request->data()['messageType'] === 'document'
                && $request->data()['content'] === 'Here is eBill of Rs.189.00 at Invoice Delivery Restaurant - Restonest'
                && $request->data()['attachment'] === [
                    'fileName' => $pdfPath,
                    'mimeType' => 'application/pdf',
                    'dataBase64' => 'data:application/pdf;base64,'.base64_encode($pdfContents),
                ]);
        });

        Http::assertSentCount(2);
    } finally {
        $tenant->delete();
    }
});

it('regenerates an invoice PDF instead of reusing a stale file without order items', function () {
    Http::preventStrayRequests();

    $tenant = Tenant::create(['name' => 'Invoice Refresh Restaurant']);

    try {
        $tenant->run(function () use ($tenant): void {
            Storage::fake('public');
            Storage::fake('local');

            $categoryId = DB::connection('tenant')
                ->table('categories')
                ->insertGetId(['name' => 'Snacks', 'type' => 'BOTH']);
            $menu = Menu::query()->create([
                'category_id' => $categoryId,
                'name' => 'Samosa',
                'price' => '25.00',
                'type' => Menu::TYPE_VEG,
            ]);
            $cart = Cart::query()->create([
                'subtotal' => '25.00',
                'total' => '25.00',
                'status' => Cart::STATUS_ORDERED,
            ]);
            CartItem::query()->create([
                'cart_id' => $cart->id,
                'menu_id' => $menu->id,
                'menu_name' => 'Samosa',
                'base_price' => '25.00',
                'unit_price' => '25.00',
                'quantity' => 1,
                'addons_total' => '0.00',
                'line_total' => '25.00',
            ]);
            $order = Order::query()->create([
                'cart_id' => $cart->id,
                'InvoiceNumber' => 'INV-REFRESH-1001',
            ]);
            Settings::query()->create([
                'business_name' => 'Invoice Refresh Restaurant',
                'business_email' => 'invoice-refresh@example.test',
                'bearer_token' => 'test-whatsapp-api-token',
            ]);

            $pdfPath = 'INV-REFRESH-1001.pdf';
            $stalePdfContents = '%PDF-stale invoice without order items';
            Storage::disk('public')->put($pdfPath, $stalePdfContents);

            (new GenerateAndSendOrderInvoice((string) $tenant->getTenantKey(), (int) $order->getKey()))
                ->handle(app(WhatsappBillingService::class));

            $pdfContents = Storage::disk('public')->get($pdfPath);

            expect($pdfContents)
                ->toStartWith('%PDF-')
                ->not->toBe($stalePdfContents);

            Http::assertSentCount(0);
        });
    } finally {
        $tenant->delete();
    }
});

it('does not process an invoice job under a different tenant context', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://whatsappapi-api.onrender.com/api/v1/messages/send' => Http::response(['sent' => true], 200),
    ]);

    $tenant = Tenant::create(['name' => 'Tenant Context Restaurant']);

    try {
        $tenant->run(function (): void {
            $job = new GenerateAndSendOrderInvoice('another-tenant', 1);

            expect(fn () => $job->handle(app(WhatsappBillingService::class)))
                ->toThrow(RuntimeException::class, 'Invoice delivery requires its dispatching tenant context.');
        });

        Http::assertSentCount(0);
    } finally {
        $tenant->delete();
    }
});
