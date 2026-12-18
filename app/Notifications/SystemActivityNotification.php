<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemActivityNotification extends Notification
{
    public function __construct(
        public readonly string $event,
        public readonly string $titleEn,
        public readonly string $titleFil,
        public readonly string $bodyEn,
        public readonly string $bodyFil,
        public readonly ?string $url = null,
        public readonly ?string $referenceType = null,
        public readonly int|string|null $referenceId = null,
        public readonly string $emailMode = 'opt-in',
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $hasEmail = is_string($notifiable->email ?? null) && $notifiable->email !== '';
        $mayEmail = $this->emailMode === 'always'
            || ($this->emailMode === 'opt-in' && (bool) ($notifiable->email_opt_in ?? false));

        if ($hasEmail && $mayEmail) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isFilipino = $notifiable instanceof User
            ? $notifiable->preferredLocale() === 'fil'
            : app()->isLocale('fil');

        $message = (new MailMessage)
            ->subject($isFilipino ? $this->titleFil : $this->titleEn)
            ->greeting($isFilipino ? 'Kumusta,' : 'Hello,')
            ->line($isFilipino ? $this->bodyFil : $this->bodyEn);

        if ($this->url !== null) {
            $message->action(
                $isFilipino ? 'Tingnan ang detalye' : 'View details',
                $this->url,
            );
        }

        return $message->salutation('ALERTA');
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title_en' => $this->titleEn,
            'title_fil' => $this->titleFil,
            'body_en' => $this->bodyEn,
            'body_fil' => $this->bodyFil,
            'url' => $this->url,
            'reference_type' => $this->referenceType,
            'reference_id' => $this->referenceId,
        ];
    }
}
