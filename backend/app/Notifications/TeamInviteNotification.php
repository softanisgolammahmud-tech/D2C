<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Team\Models\TeamInvite;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeamInviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly TeamInvite $invite,
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->invite->loadMissing('merchant');
        $merchantName = $this->invite->merchant !== null ? $this->invite->merchant->name : 'a merchant store';

        return (new MailMessage())
            ->subject('You have been invited to join '.$merchantName)
            ->line('You have been invited to join the team at '.$merchantName.'.')
            ->line('Role: '.$this->invite->role->value)
            ->line('Use this token to accept: '.$this->invite->token)
            ->line('This invite expires on '.$this->invite->expires_at->toDayDateTimeString().'.');
    }
}
