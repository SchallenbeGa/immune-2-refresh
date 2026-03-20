<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CheckFailedNotification extends Notification
{
    use Queueable;

    protected $check;

    protected $payload;

    public function __construct($check, $payload)
    {
        $this->check = $check;
        $this->payload = $payload;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $status = $this->payload['success'] ? 'OK' : 'FAILED';
        $message = (new MailMessage)
            ->subject("Check {$status}: {$this->check->name}")
            ->line("Check: {$this->check->name}")
            ->line("Type: {$this->check->type}")
            ->line('Message: '.($this->payload['message'] ?? ''))
            ->line('Response time: '.($this->payload['response_time'] ?? 'n/a').'s')
            ->line('---')
            ->line('This notification was sent by the Laravel monitoring engine.');

        return $message;
    }
}
