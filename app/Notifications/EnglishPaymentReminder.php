<?php
namespace App\Notifications;
use App\Models\EnglishMonthlyFee;
use App\Support\Money;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
class EnglishPaymentReminder extends Notification
{
    public function __construct(public EnglishMonthlyFee $fee) {}
    public function via($notifiable): array { return ['mail']; }
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('Напомняне за дължима такса')
            ->greeting('Здравейте!')
            ->line('По таксата за '.$this->fee->period->format('m.Y').' остава за плащане '.Money::format($this->fee->dueCents()).'.')
            ->action('Проверете задълженията',route('english.login'))
            ->salutation('Електронен дневник – английски език');
    }
}
