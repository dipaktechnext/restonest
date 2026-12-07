@php
    $cart = $order->cart;
    $customer = $cart->customer;
    $payments = $order->payments;
    $items = $cart->items;
    $subtotal = (float) $cart->subtotal;
    $tax = (float) $cart->tax_amount;
    $discount = (float) $cart->discount_amount;
    $total = (float) $cart->total;
    $paid = (float) $payments->where('status', 'completed')->sum('amount');
    $due = max(0, $total - $paid);
    $money = static fn ($value): string => '₹'.number_format((float) ($value ?? 0), 2);
    $isVisible = static fn ($value): bool => $value === true
        || $value === 1
        || in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'active'], true);
    $hasBusinessDetails = collect([
        $settings->business_name,
        $settings->business_address,
        $settings->business_phone,
        $settings->business_email,
        $settings->business_gst,
        $settings->business_hsn_code,
    ])->contains(fn ($value): bool => filled($value));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->InvoiceNumber }}</title>
    <style>
        @page { size: 80mm 200mm; margin: 3mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font-family: "DejaVu Sans Mono", monospace; font-size: 9px; line-height: 1.35; }
        .invoice-preview-page { width: 100%; }
        .invoice-preview-card { width: 100%; margin: 0 auto; padding: 0; border: 0; border-radius: 0; }
        .invoice-preview-heading { text-align: center; padding-bottom: 8px; border-bottom: 1px dashed #000; }
        .invoice-preview-logo { display: block; max-height: 48px; max-width: 120px; margin: 0 auto 6px; }
        .invoice-preview-business h1 { margin: 0 0 4px; font-size: 14px; font-weight: 700; text-transform: uppercase; }
        .invoice-preview-business p { margin: 2px 0; font-size: 8px; }
        .invoice-preview-number { margin-top: 8px; }
        .invoice-preview-number span { font-weight: 600; }
        .invoice-preview-number small { display: block; margin-top: 3px; }
        .invoice-preview-settings-error { margin: 8px 0 0; padding: 5px 0; border-bottom: 1px dashed #000; }
        .invoice-preview-meta { padding: 8px 0; border-bottom: 1px dashed #000; }
        .invoice-preview-meta p { margin: 0 0 3px; }
        .invoice-preview-items, .invoice-preview-payments { padding: 8px 0; border-bottom: 1px dashed #000; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 4px 2px; border-bottom: 1px dashed #777; text-align: left; vertical-align: top; overflow-wrap: break-word; }
        th { font-size: 7px; letter-spacing: 0.02em; }
        .number { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .item-name { width: 43%; }
        .item-name small { display: block; margin-top: 2px; font-size: 7px; }
        .invoice-preview-no-items { padding: 8px 0; text-align: center; }
        .invoice-preview-totals { margin: 8px 0; }
        .invoice-preview-totals td { border: 0; padding: 3px 0; }
        .invoice-view-grand-total td { padding-top: 6px; border-top: 1px dashed #000; font-size: 11px; font-weight: 700; }
        .invoice-preview-payments td small { display: block; margin-top: 2px; font-size: 7px; }
        .invoice-preview-footer { padding-top: 8px; border-top: 1px dashed #000; text-align: center; font-weight: 600; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <main class="invoice-preview-page">
        <article class="invoice-preview-card">
            <header class="invoice-preview-heading">
                @if ($businessLogoDataUri && $isVisible($settings->show_business_logo))
                    <img class="invoice-preview-logo" src="{{ $businessLogoDataUri }}" alt="Business logo">
                @endif
                <div class="invoice-preview-business">
                    @if (filled($settings->business_name))
                        <h1>{{ $settings->business_name }}</h1>
                    @endif
                    @if ($isVisible($settings->show_business_address) && filled($settings->business_address))
                        <p>{{ $settings->business_address }}</p>
                    @endif
                    @if ($isVisible($settings->show_business_phone) && filled($settings->business_phone))
                        <p>{{ $settings->business_phone }}</p>
                    @endif
                    @if ($isVisible($settings->show_business_email) && filled($settings->business_email))
                        <p>{{ $settings->business_email }}</p>
                    @endif
                    @if ($isVisible($settings->show_business_gst) && filled($settings->business_gst))
                        <p>GST: {{ $settings->business_gst }}</p>
                    @endif
                    @if ($isVisible($settings->show_business_hsn_code) && filled($settings->business_hsn_code))
                        <p>HSN: {{ $settings->business_hsn_code }}</p>
                    @endif
                </div>
                <div class="invoice-preview-number">
                    <span>Invoice: {{ $order->InvoiceNumber }}</span>
                    <small>{{ $order->created_at?->format('d M Y, h:i A') ?? '—' }}</small>
                </div>
            </header>

            @unless ($hasBusinessDetails)
                <p class="invoice-preview-settings-error">Restaurant details are missing from settings.</p>
            @endunless

            <section class="invoice-preview-meta">
                <p><strong>{{ $cart->table?->table_number ? 'Table '.$cart->table->table_number : ucfirst(str_replace('_', ' ', $cart->order_type ?? 'order')) }}</strong>
                    @if (filled($cart->table?->name))
                        · {{ $cart->table->name }}
                    @endif
                </p>
                <p>Customer: {{ $customer?->name ?? 'Customer' }}</p>
                @if (filled($customer?->phone))
                    <p>Mobile: {{ $customer->phone }}</p>
                @endif
                @if (filled($cart->waiter_name))
                    <p>Served by: {{ $cart->waiter_name }}</p>
                @endif
                @if (filled($cart->notes))
                    <p>Order notes: {{ $cart->notes }}</p>
                @endif
            </section>

            <section class="invoice-preview-items" aria-label="Ordered items">
                <table>
                    <thead>
                        <tr>
                            <th class="item-name">ITEM</th>
                            <th class="center">QTY</th>
                            <th class="number">PRICE</th>
                            <th class="number">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td class="item-name">
                                    <strong>{{ $item->menu_name ?: 'Menu item' }}</strong>
                                    @if (filled($item->variant_name))
                                        <small>{{ $item->variant_name }}</small>
                                    @endif
                                    @if ($item->addons->isNotEmpty())
                                        <small>Add-ons:
                                            @foreach ($item->addons as $addon)
                                                {{ $addon->addon_name ?? 'Add-on' }} ({{ $money($addon->price) }})@if (! $loop->last), @endif
                                            @endforeach
                                        </small>
                                    @elseif ((float) $item->addons_total > 0)
                                        <small>Add-ons: {{ $money($item->addons_total) }}</small>
                                    @endif
                                    @if (filled($item->notes))
                                        <small>{{ $item->notes }}</small>
                                    @endif
                                </td>
                                <td class="center">{{ $item->quantity }}</td>
                                <td class="number">{{ $money($item->unit_price) }}</td>
                                <td class="number">{{ $money($item->line_total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="invoice-preview-no-items">No item details are available for this invoice.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <table class="invoice-preview-totals">
                <tbody>
                    <tr><td>Subtotal</td><td class="number">{{ $money($subtotal) }}</td></tr>
                    <tr><td>Tax ({{ number_format((float) $cart->tax_percent, 2) }}%)</td><td class="number">{{ $money($tax) }}</td></tr>
                    <tr>
                        <td>Discount
                            @if ((float) $cart->discount_value > 0)
                                ({{ number_format((float) $cart->discount_value, 2) }}{{ $cart->discount_type === 'percent' ? '%' : '' }})
                            @endif
                        </td>
                        <td class="number">-{{ $money($discount) }}</td>
                    </tr>
                    <tr class="invoice-view-grand-total"><td>Total</td><td class="number">{{ $money($total) }}</td></tr>
                    <tr><td>Paid</td><td class="number">{{ $money($paid) }}</td></tr>
                    <tr><td>Due</td><td class="number">{{ $money($due) }}</td></tr>
                </tbody>
            </table>

            <section class="invoice-preview-payments" aria-label="Payment details">
                <strong>Payment details</strong>
                <table>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>
                                    {{ $payment->payment_method }} · {{ ucfirst($payment->status) }}
                                    <small>{{ $payment->created_at?->format('d M Y, h:i A') ?? '—' }}</small>
                                </td>
                                <td class="number">{{ $money($payment->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2">No payment records are available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <footer class="invoice-preview-footer">Thank you!</footer>
        </article>
    </main>
</body>
</html>
