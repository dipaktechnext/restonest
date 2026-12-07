Restaurant creation approval

A master admin requested approval to create {{ $restaurantName }}.
Restaurant owner: {{ $ownerEmail }}
Selected plan: {{ $planName }} ({{ ucfirst($billingCycle) }}) — {{ $currency }} {{ number_format($amountPaise / 100, 2) }} plus GST.

One-time code: {{ $otp }}
This code expires in {{ $expiresIn }} minutes. Do not share the code.
