<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restaurant creation approval</title>
</head>
<body style="margin: 0; padding: 32px 16px; background: #f5f7ef; color: #1d2b1d; font-family: Arial, sans-serif;">
    <main style="max-width: 560px; margin: 0 auto; padding: 32px; background: #fff; border: 1px solid #e3e9dc; border-radius: 12px;">
        <h1 style="margin: 0 0 16px; font-size: 24px;">Restaurant creation approval</h1>
        <p style="margin: 0 0 16px; line-height: 1.6;">A master admin requested approval to create <strong>{{ $restaurantName }}</strong>.</p>
        <p style="margin: 0 0 16px; line-height: 1.6;">Restaurant owner: {{ $ownerEmail }}</p>
        <p style="margin: 0 0 16px; line-height: 1.6;">Selected plan: {{ $planName }} ({{ ucfirst($billingCycle) }}) — {{ $currency }} {{ number_format($amountPaise / 100, 2) }} plus GST.</p>
        <p style="margin: 0 0 16px; line-height: 1.6;">Enter this one-time code in the admin panel:</p>
        <p style="margin: 0 0 24px; color: #238a16; font-size: 32px; font-weight: 700; letter-spacing: 0.2em;">{{ $otp }}</p>
        <p style="margin: 0; color: #687568; font-size: 14px; line-height: 1.6;">This code expires in {{ $expiresIn }} minutes. If you did not request this, do not share the code.</p>
    </main>
</body>
</html>
