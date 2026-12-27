<?php

namespace App\Notifications;

use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * What is new in an item's repair history: for its owner, or for the fixer
 * looking after it when it is the owner who has written.
 */
class RepairUpdate extends EmailNotification
{
    /**
     * @param  Collection<int, Note>  $notes
     */
    public function __construct(public Item $item, public Collection $notes) {}

    /**
     * The notes may have been deleted while this was waiting in the queue.
     */
    public function shouldSend(User $user): bool
    {
        return $this->notes->isNotEmpty();
    }

    public function toMail(User $user): MailMessage
    {
        $this->notes->loadMissing('user');
        $isOwner = $this->item->isOwnedBy($user);

        $mail = $this->mail($user, $isOwner
            ? __('Item :id: news about your repair', ['id' => $this->item->id])
            : __('Item :id: a message from the owner', ['id' => $this->item->id]))
            ->line($this->html($isOwner
                ? __('There is news about **item :id**, :item.', $this->itemDetails())
                : __('The owner of **item :id**, :item, has added to its repair history.', $this->itemDetails())))
            ->line(__('Its status is **:status**.', ['status' => $this->item->status->label()]));

        foreach ($this->notes as $note) {
            $this->describe($mail, $note);
        }

        return $mail
            ->action(__('See item :id', ['id' => $this->item->id]), route('items.show', $this->item))
            ->line(__('To answer, add a note on the item’s page.'))
            ->line(__('You can turn these emails off in [your settings](:url).', ['url' => route('profile.edit')]));
    }

    private function describe(MailMessage $mail, Note $note): void
    {
        $name = $this->plain($note->user->name ?? __('A volunteer'));

        if ($note->changedStatus()) {
            $mail->line($this->html(__('**:name** marked it as **:status**.', ['name' => $name, 'status' => $note->status_new->label()])));
        }

        if ($note->note !== '') {
            $mail->line($this->html(__('**:name** wrote:', ['name' => $name])));
            $this->quote($mail, $note->note);
        }
    }

    /**
     * @return array{id: int, item: string}
     */
    private function itemDetails(): array
    {
        return ['id' => $this->item->id, 'item' => $this->plain($this->item->description)];
    }
}
