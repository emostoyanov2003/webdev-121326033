<?php
namespace App\Notifications;
use App\Models\{EnglishEnrollmentRequest,EnglishChild};
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class EnglishEnrollmentRequestDecision extends Notification
{
    public function __construct(protected EnglishEnrollmentRequest $enrollmentRequest,protected bool $approved,protected ?EnglishChild $child=null){}
    public function via($notifiable): array { return ['mail']; }
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->approved?'Одобрено заявление за записване':'Отхвърлено заявление за записване')
            ->greeting('Здравейте!')
            ->line($this->approved?'Вашето заявление за записване за английски език е одобрено.':'Вашето заявление за записване не е одобрено.')
            ->line('Подробности за решението са достъпни в електронния дневник.')
            ->action('Към електронния дневник',route('english.login'))->salutation('Електронен дневник – английски език');
    }
}
