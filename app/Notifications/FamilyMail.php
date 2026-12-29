<?php

namespace App\Notifications;

use Closure;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** One plain email. The text is built when it is sent, in the language of the person who receives it. */
class FamilyMail extends Notification
{
    /** @param Closure(object): array{subject: string, lines: string[], button?: string, url?: string} $text */
    public function __construct(private Closure $text) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::message(($this->text)($notifiable));
    }

    public static function message(array $text): MailMessage
    {
        return (new MailMessage)->subject($text['subject'])->view(['mail.family', 'mail.family-text'], $text + ['button' => null, 'url' => null]);
    }

    /** A mail server that is down must not undo the work that the email tells about. */
    public static function deliver(mixed $to, Closure $text): bool
    {
        return rescue(function () use ($to, $text) {
            Notifications::send($to, new self($text));

            return true;
        }, false);
    }
}
