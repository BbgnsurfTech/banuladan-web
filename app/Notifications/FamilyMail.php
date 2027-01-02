<?php

namespace App\Notifications;

use App\Enums\Note;
use App\Models\User;
use App\Support\Push;
use Closure;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** Every email of the site, in one design (resources/views/mail). The text is built when it is sent, in the language of the person who receives it. */
class FamilyMail extends Notification
{
    /** @param Closure(object): array{subject: string, lines: string[], quote?: string, sections?: array, stop?: string, button?: string, url?: string} $text */
    public function __construct(private Closure $text) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::message($notifiable, ($this->text)($notifiable));
    }

    public static function message(object $to, array $text): MailMessage
    {
        $mail = (new MailMessage)->subject($text['subject'])->view(['mail.family', 'mail.family-text'], $text + ['name' => $to->name ?? null, 'quote' => null, 'sections' => [], 'button' => null, 'url' => null, 'stop' => null]);

        // Mail programs show their own button for this, and trust the site more.
        return empty($text['stop']) ? $mail : $mail->withSymfonyMessage(function ($message) use ($text) {
            $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$text['stop'].'>');
            $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        });
    }

    /**
     * A mail server that is down must not undo the work that the email tells about.
     *
     * @param  ?array{Note, Closure(): string}  $phone  the kind and the words of a notification on the phone about the same. Without names: see Push
     */
    public static function deliver(mixed $to, Closure $text, ?array $phone = null): bool
    {
        if ($phone) {
            rescue(fn () => Push::tell($to instanceof User ? [$to] : $to, $phone[0], $phone[1], $text($to)['url']));
        }

        return rescue(function () use ($to, $text) {
            Notifications::send($to, new self($text));

            return true;
        }, false);
    }
}
