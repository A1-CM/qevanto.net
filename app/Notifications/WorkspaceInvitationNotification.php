<?php

namespace App\Notifications;

use App\Models\WorkspaceInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class WorkspaceInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public WorkspaceInvitation $invitation) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $acceptUrl = URL::temporarySignedRoute(
            'workspace.invites.accept',
            $this->invitation->expires_at,
            ['token' => $this->invitation->token],
        );

        return (new MailMessage)
            ->subject('You are invited to '.$this->invitation->workspace->name.' on Qevanto')
            ->greeting('You have been invited to a Qevanto workspace')
            ->line('Your role will be '.$this->invitation->role.'.')
            ->line('If you do not have an account yet, create one with this email address, verify it, then open this link again.')
            ->action('Accept invitation', $acceptUrl)
            ->line('This invitation expires '.$this->invitation->expires_at->diffForHumans().'.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
