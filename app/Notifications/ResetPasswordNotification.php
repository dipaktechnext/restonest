<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);

        return $this->buildMailMessage($url)
            ->subject('Reset your Restonest password')
            ->view(
                ['emails.password-reset', 'emails.password-reset-text'],
                [
                    'name' => $notifiable->name,
                    'resetUrl' => $url,
                    'expiresIn' => config(
                        'auth.passwords.'.config('auth.defaults.passwords').'.expire',
                    ),
                ],
            );
    }
}
