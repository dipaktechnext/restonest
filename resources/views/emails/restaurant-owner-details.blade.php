{{-- <!--<!DOCTYPE html>-->
<!--<html lang="en">-->
<!--<head>-->
<!--    <meta charset="utf-8">-->
<!--    <meta name="viewport" content="width=device-width, initial-scale=1">-->
<!--    <title>Your restaurant account is ready</title>-->
<!--</head>-->
<!--<body style="margin: 0; padding: 28px 14px; background: #f4f6f3; color: #243024; font-family: Arial, Helvetica, sans-serif;">-->
<!--    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse: collapse;">-->
<!--        <tr>-->
<!--            <td align="center">-->
<!--                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 580px; border: 1px solid #e1e5df; border-radius: 8px; background: #ffffff; border-collapse: separate;">-->
<!--                    <tr>-->
<!--                        <td style="padding: 25px 30px 18px; border-bottom: 1px solid #e8ebe6;">-->
<!--                            <img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest" width="164" style="display: block; width: 164px; height: auto; border: 0;">-->
<!--                        </td>-->
<!--                    </tr>-->
<!--                    <tr>-->
<!--                        <td style="padding: 28px 30px 30px;">-->
<!--                            <p style="margin: 0 0 10px; color: #54724f; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;">Restaurant account</p>-->
<!--                            <h1 style="margin: 0 0 18px; color: #243024; font-size: 23px; font-weight: 600; line-height: 1.3;">Your account is ready</h1>-->
<!--                            <p style="margin: 0 0 14px; font-size: 15px; line-height: 1.6;">Hello {{ $ownerName }},</p>-->
<!--                            <p style="margin: 0 0 20px; font-size: 15px; line-height: 1.6;">The <strong>{{ $restaurantName }}</strong> workspace has been created for you.</p>-->

<!--                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin: 0 0 22px; border-collapse: collapse; background: #f7f8f6;">-->
<!--                                <tr>-->
<!--                                    <td style="padding: 13px 15px; color: #687268; font-size: 12px; font-weight: 700; text-transform: uppercase;">Account email</td>-->
<!--                                    <td align="right" style="padding: 13px 15px; color: #243024; font-size: 14px; word-break: break-word;">{{ $ownerEmail }}</td>-->
<!--                                </tr>-->
<!--                            </table>-->

<!--                            <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6;">Set a password using the secure, one-time link below.</p>-->
<!--                            <p style="margin: 0 0 22px;">-->
<!--                                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 12px 19px; border-radius: 4px; background: #238a16; color: #ffffff; font-size: 14px; font-weight: 700; text-decoration: none;">Set your password</a>-->
<!--                            </p>-->
<!--                            <p style="margin: 0 0 7px; color: #687268; font-size: 13px; line-height: 1.55;">If the button does not work, copy this link into your browser:</p>-->
<!--                            <p style="margin: 0 0 22px; font-size: 13px; line-height: 1.55; overflow-wrap: anywhere;">-->
<!--                                <a href="{{ $resetUrl }}" style="color: #176d13; word-break: break-all;">{{ $resetUrl }}</a>-->
<!--                            </p>-->
<!--                            <p style="margin: 0; padding-top: 16px; border-top: 1px solid #e8ebe6; color: #687268; font-size: 12px; line-height: 1.6;">This link expires in {{ $resetExpiresIn }} minutes and can only be used once. For your security, this email does not contain a temporary password.</p>-->
<!--                        </td>-->
<!--                    </tr>-->
<!--                </table>-->
<!--            </td>-->
<!--        </tr>-->
<!--    </table>-->
<!--</body>-->
<!--</html>--> --}}




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Restaurant Account Is Ready</title>
</head>

<body style="margin:0; padding:40px 15px; background:#f2f6ef; color:#263326; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="max-width:580px; background:#ffffff; border:1px solid #e3eadf; border-radius:16px; overflow:hidden;">

                    <tr>
                        <td align="center" style="padding:26px 30px; background:#238a16; border-bottom:1px solid #edf1ea;">
                            <img src="https://restonest.com/assets/images/logo4.png"
                                alt="Restonest" width="164"
                                style="display:block; width:164px; max-width:100%; height:auto; border:0;">
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:34px 30px 30px; background:#f0f8ed;">
                            <div style="width:58px; height:58px; margin:0 auto 17px; background:#e0f1d9; border-radius:50%; text-align:center; line-height:58px;">
                                <span style="color:#238a16; font-size:29px; font-weight:700;">&#10003;</span>
                            </div>

                            <p style="margin:0 0 9px; color:#238a16; font-size:12px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase;">
                                Welcome to Restonest
                            </p>

                            <h1 style="margin:0 0 12px; color:#243024; font-size:20px; line-height:1.3; font-weight:700;">
                                Your Account Is Ready!
                            </h1>

                            <p style="max-width:420px; margin:0 auto; color:#647260; font-size:14px; line-height:1.7;">
                                Your restaurant workspace has been successfully created. You're just one step away from getting started.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:30px 32px 15px;">

                            <p style="margin:0 0 13px; color:#344234; font-size:15px; line-height:1.6;">
                                Hello <strong>{{ $ownerName }}</strong>,
                            </p>

                            <p style="margin:0 0 23px; color:#5e6b5b; font-size:14px; line-height:1.7;">
                                Your <strong style="color:#263326;">{{ $restaurantName }}</strong> workspace is ready. Set your password to securely access your restaurant management dashboard.
                            </p>

                            <div style="padding:20px; background:#f8faf6; border:1px solid #e5ede0; border-radius:12px;">

                                <p style="margin:0 0 15px; color:#238a16; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                                    Your Account Details
                                </p>

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                    <tr>
                                        <td style="padding:11px 0 5px; color:#7a8676; font-size:12px;">
                                            Restaurant Name
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:0 0 13px; color:#263326; font-size:15px; font-weight:700; border-bottom:1px solid #e8eee4;">
                                            {{ $restaurantName }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:13px 0 5px; color:#7a8676; font-size:12px;">
                                            Account Email
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding:0; color:#263326; font-size:14px; font-weight:600; word-break:break-word;">
                                            {{ $ownerEmail }}
                                        </td>
                                    </tr>
                                </table>

                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:24px 32px 12px;">

                            <h2 style="margin:0 0 9px; color:#263326; font-size:19px; font-weight:700;">
                                Set Up Your Password
                            </h2>

                            <p style="margin:0 0 22px; color:#6c7869; font-size:13px; line-height:1.6;">
                                Create a secure password to activate your account access.
                            </p>

                            <a href="{{ $resetUrl }}"
                                style="display:inline-block; padding:15px 30px; background:#238a16; color:#ffffff; border-radius:8px; font-size:15px; font-weight:700; text-decoration:none;">
                                Set Your Password &nbsp; &#8594;
                            </a>

                        </td>
                    </tr>

                    <tr>
                        <td style="padding:20px 32px 25px;">

                            <p style="margin:0 0 8px; color:#7a8676; font-size:12px; line-height:1.6;">
                                Button not working? Copy and paste this link into your browser:
                            </p>

                            <p style="margin:0 0 20px; font-size:12px; line-height:1.7; overflow-wrap:anywhere;">
                                <a href="{{ $resetUrl }}" style="color:#238a16; text-decoration:underline; word-break:break-all;">
                                    {{ $resetUrl }}
                                </a>
                            </p>

                            <div style="padding:15px 17px; background:#fff8ed; border:1px solid #f1e5ce; border-radius:9px;">
                                <p style="margin:0 0 5px; color:#95641d; font-size:13px; font-weight:700;">
                                    Security Notice
                                </p>
                                <p style="margin:0; color:#786b55; font-size:12px; line-height:1.7;">
                                    This link expires in <b>{{ $resetExpiresIn }}</b> minutes and can only be used once. Never share your password setup link with anyone.
                                </p>
                            </div>

                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:22px 25px; background:#f7f9f6; border-top:1px solid #e8eee5;">

                            <p style="margin:0 0 6px; color:#238a16; font-size:16px; font-weight:700;">
                                Restonest
                            </p>

                            <p style="margin:0 0 10px; color:#879183; font-size:12px; line-height:1.6;">
                                Seamless Operations, Faster Billing,<br>
                                Exceptional Customer Experiences.
                            </p>

                            <p style="margin:0; color:#a0a99d; font-size:11px;">
                                This is an automated email. Please do not reply.
                            </p>

                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</body>
</html>
