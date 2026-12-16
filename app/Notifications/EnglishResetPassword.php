<?php
namespace App\Notifications;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class EnglishResetPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('Възстановяване на парола – английски език')
            ->greeting('Здравейте!')->line('Получавате този имейл по заявка за възстановяване на парола.')
            ->action('Нова парола',route('english.password.reset',['token'=>$this->token,'email'=>$notifiable->getEmailForPasswordReset()]))
            ->line('Връзката е валидна 60 минути. Ако не сте заявили промяна, игнорирайте съобщението.');
    }
}
