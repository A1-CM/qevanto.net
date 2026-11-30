<?php

namespace App\Notifications;

use App\Models\ContactSubmission;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactSubmissionNotification extends Notification
{
    public function __construct(public ContactSubmission $submission) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('New Qevanto contact request')
            ->greeting('New contact request')
            ->line('From: '.$this->submission->name.' <'.$this->submission->email.'>');

        if ($this->submission->company) {
            $mail->line('Company: '.$this->submission->company);
        }

        return $mail
            ->line('Topic: '.($this->submission->topic ?: 'General inquiry'))
            ->line('Message:')
            ->line($this->submission->message)
            ->replyTo($this->submission->email, $this->submission->name);
    }
}
