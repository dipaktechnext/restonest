{{-- <!--<!DOCTYPE html>-->
<!--<html lang="en">-->
<!--<head>-->
<!--    <meta charset="utf-8">-->
<!--    <meta name="viewport" content="width=device-width, initial-scale=1">-->
<!--    <title>Restaurant creation approval</title>-->
<!--</head>-->
<!--<body style="margin: 0; padding: 32px 16px; background: #f5f7ef; color: #1d2b1d; font-family: Arial, sans-serif;">-->
<!--    <main style="max-width: 560px; margin: 0 auto; padding: 32px; background: #fff; border: 1px solid #e3e9dc; border-radius: 12px;">-->
<!--        <h1 style="margin: 0 0 16px; font-size: 24px;">Restaurant creation approval</h1>-->
<!--        <p style="margin: 0 0 16px; line-height: 1.6;">A master admin requested approval to create <strong>{{ $restaurantName }}</strong>.</p>-->
<!--        <p style="margin: 0 0 16px; line-height: 1.6;">Restaurant owner: {{ $ownerEmail }}</p>-->
<!--        <p style="margin: 0 0 16px; line-height: 1.6;">Selected plan: {{ $planName }} ({{ ucfirst($billingCycle) }}) — {{ $currency }} {{ number_format($amountPaise / 100, 2) }} plus GST.</p>-->
<!--        <p style="margin: 0 0 16px; line-height: 1.6;">Enter this one-time code in the admin panel:</p>-->
<!--        <p style="margin: 0 0 24px; color: #238a16; font-size: 32px; font-weight: 700; letter-spacing: 0.2em;">{{ $otp }}</p>-->
<!--        <p style="margin: 0; color: #687568; font-size: 14px; line-height: 1.6;">This code expires in {{ $expiresIn }} minutes. If you did not request this, do not share the code.</p>-->
<!--    </main>-->
<!--</body>-->
<!--</html>--> --}}



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restaurant Creation Approval</title>
</head>
<body style="margin:0; padding:40px 16px; background:#f3f6f1; color:#263326; font-family:Arial, Helvetica, sans-serif;">

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="max-width:580px; background:#ffffff; border:1px solid #e5ebe2; border-radius:16px; overflow:hidden;">

                    <tr>
                        <td style="padding:30px 36px; background:#238a16; text-align:center;">
                            <div style="display:block; margin-bottom:5px;">
                               <img src="https://restonest.com/assets/images/logo4.png" style="width:150px;filter: "/>
                            </div>
                            <div style="display:inline-block; padding:9px 15px; margin-bottom:5px; border:1px solid rgba(255,255,255,0.3); border-radius:30px; color:#ffffff; font-size:12px; font-weight:600; letter-spacing:1px;">
                                RESTAURANT APPROVAL
                            </div>
                            <p style="margin:5px 0 0; color:#e8f7e4; font-size:14px; line-height:1.5;">
                                Admin approval is required to continue.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:34px 36px 20px;">
                            <p style="margin:0 0 10px; color:#687568; font-size:14px; line-height:1.6;">
                                Hello Admin,
                            </p>
                            <p style="margin:0 0 24px; color:#344234; font-size:15px; line-height:1.7;">
                                A master admin has requested approval to create a new restaurant. Please review the details below.
                            </p>

                            <div style="padding:20px; background:#f7faf5; border:1px solid #e6eee2; border-radius:12px;">
                                <p style="margin:0 0 15px; color:#238a16; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                                    Restaurant Details
                                </p>

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                    <tr>
                                        <td style="padding:9px 0; color:#788476; font-size:13px; width:40%;">Restaurant</td>
                                        <td style="padding:9px 0; color:#263326; font-size:14px; font-weight:700;">{{ $restaurantName }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:9px 0; color:#788476; font-size:13px; border-top:1px solid #e7ede4;">Owner Email</td>
                                        <td style="padding:9px 0; color:#263326; font-size:14px; border-top:1px solid #e7ede4;">{{ $ownerEmail }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:9px 0; color:#788476; font-size:13px; border-top:1px solid #e7ede4;">Selected Plan</td>
                                        <td style="padding:9px 0; color:#263326; font-size:14px; font-weight:600; border-top:1px solid #e7ede4;">{{ $planName }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:9px 0; color:#788476; font-size:13px; border-top:1px solid #e7ede4;">Billing Cycle</td>
                                        <td style="padding:9px 0; color:#263326; font-size:14px; border-top:1px solid #e7ede4;">{{ ucfirst($billingCycle) }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:9px 0 0; color:#788476; font-size:13px; border-top:1px solid #e7ede4;">Amount</td>
                                        <td style="padding:9px 0 0; color:#238a16; font-size:15px; font-weight:700; border-top:1px solid #e7ede4;">{{ $currency }} {{ number_format($amountPaise / 100, 2) }} + GST</td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:10px 36px 30px;">
                            <div style="text-align:center; padding:25px 20px; background:#f0f8ed; border:1px solid #dcebd6; border-radius:12px;">
                                <p style="margin:0 0 8px; color:#53634f; font-size:13px; font-weight:600;">
                                    YOUR ONE-TIME APPROVAL CODE
                                </p>

                                <div style="display:inline-block; padding:13px 20px; margin:8px 0 10px; background:#ffffff; border:1px dashed #9bc68e; border-radius:9px; color:#238a16; font-size:34px; font-weight:700; letter-spacing:9px;">
                                    {{ $otp }}
                                </div>

                                <p style="margin:5px 0 0; color:#687568; font-size:12px; line-height:1.5;">
                                    Enter this code in the admin panel to approve the request.
                                </p>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:0 36px 30px;">
                            <div style="padding:15px 17px; background:#fff8ed; border:1px solid #f3e5c9; border-radius:10px;">
                                <p style="margin:0 0 5px; color:#95641d; font-size:13px; font-weight:700;">
                                    Security Notice
                                </p>
                                <p style="margin:0; color:#786b55; font-size:13px; line-height:1.6;">
                                    This code expires in <b>{{ $expiresIn }}</b> minutes. Never share it with anyone. If you did not request this approval, ignore this email.
                                </p>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:20px 30px; background:#f7f9f6; border-top:1px solid #e9eee6; text-align:center;">
                            <p style="margin:0 0 5px; color:#238a16; font-size:15px; font-weight:700;">
                                Restonest
                            </p>
                            <p style="margin:0; color:#899287; font-size:11px; line-height:1.6;">
                                Restaurant Management System<br>
                                This is an automated notification. Please do not reply.
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
