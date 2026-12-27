<?php

namespace App\Http\Controllers;

use App\Actions\Events\SendEventMessage;
use App\Enums\MessageAudience;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\EventMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventMessageController extends Controller
{
    public function index(Event $event, SendEventMessage $send): Response
    {
        Gate::authorize('email', $event);

        return Inertia::render('events/Messages', [
            'event' => new EventResource($event->load('venue')),
            'audiences' => array_map(fn (MessageAudience $audience) => [
                'value' => $audience->value,
                'label' => $audience->label(),
                'count' => $send->recipients($event, $audience)->count(),
            ], MessageAudience::cases()),
            'unconfirmed' => $event->attendees()->whereNull('email_verified_at')->count(),
            'messages' => $event->messages()->with('sender')->latest()->latest('id')->get()->map(fn (EventMessage $message) => [
                'id' => $message->id,
                'subject' => $message->subject,
                'body' => $message->body,
                'audience' => $message->audience->label(),
                'recipients_count' => $message->recipients_count,
                'sender' => $message->sender?->name,
                'created_at' => $message->created_at,
            ]),
        ]);
    }

    public function store(Request $request, Event $event, SendEventMessage $send): RedirectResponse
    {
        Gate::authorize('email', $event);

        $input = $request->validate([
            'audience' => ['required', Rule::enum(MessageAudience::class)],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ], attributes: ['body' => 'message']);

        $message = $send->handle(
            $request->user(),
            $event,
            MessageAudience::from($input['audience']),
            $request->string('subject')->squish()->toString(),
            $input['body'],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(
            '{1} Your message is on its way to one person.|[2,*] Your message is on its way to :count people.',
            $message->recipients_count,
        )]);

        return back();
    }
}
