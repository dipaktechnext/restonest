<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset your Restonest password</title>
</head>
<body style="margin: 0; padding: 32px 16px; background: #f5f7ef; color: #1d2b1d; font-family: Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 560px; background: #ffffff; border: 1px solid #e3e9dc; border-radius: 12px;">
                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 24px;"><img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest" width="180" style="display: block; width: 180px; height: auto;"></p>
                            <h1 style="margin: 0 0 16px; font-size: 24px;">Reset your password</h1>
                            <p style="margin: 0 0 16px; line-height: 1.6;">Hello {{ $name }},</p>
                            <p style="margin: 0 0 24px; line-height: 1.6;">We received a request to reset the password for your account. Use the button below to choose a new password.</p>
                            <p style="margin: 0 0 24px;">
                                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 13px 22px; border-radius: 6px; background: #238a16; color: #ffffff; font-weight: 700; text-decoration: none;">Reset password</a>
                            </p>
                            <p style="margin: 0 0 16px; line-height: 1.6;">This link expires in {{ $expiresIn }} minutes and can only be used once.</p>
                            <p style="margin: 0 0 8px; line-height: 1.6;">If the button does not work, copy and paste this link into your browser:</p>
                            <p style="margin: 0 0 24px; overflow-wrap: anywhere;"><a href="{{ $resetUrl }}" style="color: #176d13;">{{ $resetUrl }}</a></p>
                            <p style="margin: 0; color: #687568; font-size: 14px; line-height: 1.6;">If you did not request a password reset, you can ignore this email. Your password will remain unchanged.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
