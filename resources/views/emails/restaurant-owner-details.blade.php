<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your restaurant account is ready</title>
</head>
<body style="margin: 0; padding: 28px 14px; background: #f4f6f3; color: #243024; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse: collapse;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 580px; border: 1px solid #e1e5df; border-radius: 8px; background: #ffffff; border-collapse: separate;">
                    <tr>
                        <td style="padding: 25px 30px 18px; border-bottom: 1px solid #e8ebe6;">
                            <img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest" width="164" style="display: block; width: 164px; height: auto; border: 0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 28px 30px 30px;">
                            <p style="margin: 0 0 10px; color: #54724f; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;">Restaurant account</p>
                            <h1 style="margin: 0 0 18px; color: #243024; font-size: 23px; font-weight: 600; line-height: 1.3;">Your account is ready</h1>
                            <p style="margin: 0 0 14px; font-size: 15px; line-height: 1.6;">Hello {{ $ownerName }},</p>
                            <p style="margin: 0 0 20px; font-size: 15px; line-height: 1.6;">The <strong>{{ $restaurantName }}</strong> workspace has been created for you.</p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin: 0 0 22px; border-collapse: collapse; background: #f7f8f6;">
                                <tr>
                                    <td style="padding: 13px 15px; color: #687268; font-size: 12px; font-weight: 700; text-transform: uppercase;">Account email</td>
                                    <td align="right" style="padding: 13px 15px; color: #243024; font-size: 14px; word-break: break-word;">{{ $ownerEmail }}</td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.6;">Set a password using the secure, one-time link below.</p>
                            <p style="margin: 0 0 22px;">
                                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 12px 19px; border-radius: 4px; background: #238a16; color: #ffffff; font-size: 14px; font-weight: 700; text-decoration: none;">Set your password</a>
                            </p>
                            <p style="margin: 0 0 7px; color: #687268; font-size: 13px; line-height: 1.55;">If the button does not work, copy this link into your browser:</p>
                            <p style="margin: 0 0 22px; font-size: 13px; line-height: 1.55; overflow-wrap: anywhere;">
                                <a href="{{ $resetUrl }}" style="color: #176d13; word-break: break-all;">{{ $resetUrl }}</a>
                            </p>
                            <p style="margin: 0; padding-top: 16px; border-top: 1px solid #e8ebe6; color: #687268; font-size: 12px; line-height: 1.6;">This link expires in {{ $resetExpiresIn }} minutes and can only be used once. For your security, this email does not contain a temporary password.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
