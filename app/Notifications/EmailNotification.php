<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\HtmlString;

/**
 * Shared by everything we email to people with an account.
 */
#[DeleteWhenMissingModels]
abstract class EmailNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    abstract public function toMail(User $user): MailMessage;

    /**
     * An unconfirmed address may belong to somebody else.
     *
     * @return list<string>
     */
    public function via(User $user): array
    {
        return $user->hasVerifiedEmail() ? ['mail'] : [];
    }

    protected function mail(User $user, string $subject): MailMessage
    {
        return (new MailMessage)
            ->subject($subject)
            ->replyTo(config('mail.contact_address'))
            ->greeting(__('Hello :name,', ['name' => preg_replace('/[^\p{L}\p{N} .\'’-]/u', '', $user->name)]))
            ->salutation(__('Repair Cafe Leighton Buzzard'));
    }

    protected function day(Event $event): string
    {
        return $event->starts_at->format('l j F Y');
    }

    /**
     * For example "10:30 to 13:30 at Pages Park Pavilion".
     */
    protected function timeAndPlace(Event $event): string
    {
        return __(':start to :end at :venue', [
            'start' => $event->starts_at->format('H:i'),
            'end' => $event->ends_at->format('H:i'),
            'venue' => $this->plain($event->venue->name),
        ]);
    }

    /**
     * Text for use inside html(). Emails are written in Markdown, so encode
     * every character that could turn what people typed into links or markup.
     */
    protected function plain(string $text): string
    {
        return (string) preg_replace_callback(
            '/[^\p{L}\p{N} ]/u',
            fn (array $match) => mb_encode_numericentity($match[0], [0, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
            (string) preg_replace('/\s+/u', ' ', $text),
        );
    }

    /**
     * Add something people have typed, word for word, keeping its paragraphs
     * and line breaks.
     */
    protected function quote(MailMessage $mail, string $text): void
    {
        foreach (preg_split('/\R{2,}/', trim($text)) ?: [] as $paragraph) {
            // Escaped, and wrapped in a tag so that Markdown leaves it alone.
            $mail->line(new HtmlString('<p>'.nl2br(e($paragraph), false).'</p>'));
        }
    }

    /**
     * A line that includes plain() text, already safe to use as it is.
     */
    protected function html(string $line): HtmlString
    {
        return new HtmlString($line);
    }
}
