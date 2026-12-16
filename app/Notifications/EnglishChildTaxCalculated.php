<?php
namespace App\Notifications;
use App\Models\EnglishMonthlyFee;
use App\Support\Money;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
class EnglishChildTaxCalculated extends Notification
{
    public function __construct(public EnglishMonthlyFee $fee) {}
    public function via($notifiable): array { return ['mail']; }
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('Начислена месечна такса за английски език')
            ->greeting('Здравейте!')
            ->line('За отчетен период '.$this->fee->period->format('m.Y').' е начислена такса за допълнителни занимания по английски език: '.Money::format($this->fee->amount_cents).'.')
            ->line('Стандартни посещения: '.$this->fee->standard_count.'; двойни посещения: '.$this->fee->double_count.'.')
            ->line('Подробна разбивка, задължения и възможност за плащане са достъпни след вход.')
            ->action('Към електронния дневник',route('english.login'))
            ->salutation('Електронен дневник – английски език');
    }
}
