<?php
namespace App\Notifications;
use App\Models\EnglishVisitDeletionRequest;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class EnglishVisitDeletionRequestDecision extends Notification
{
    public function __construct(protected EnglishVisitDeletionRequest $deletionRequest,protected bool $approved){}
    public function via($notifiable): array { return ['mail']; }
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject('Решение по заявка за изтриване на посещение')
            ->greeting('Здравейте!')->line($this->approved?'Заявката е одобрена.':'Заявката е отхвърлена.')
            ->action('Към електронния дневник',route('english.login'))->salutation('Електронен дневник – английски език');
    }
}
