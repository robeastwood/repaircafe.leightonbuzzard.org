<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Contact', ['email' => config('mail.contact_address')]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        Mail::to(config('mail.contact_address'))->send(new ContactMessage(
            senderName: $request->string('name')->squish()->toString(),
            senderEmail: $request->string('email')->toString(),
            topic: $request->string('subject')->squish()->toString(),
            body: $request->string('message')->toString(),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thank you. Your message has been sent.')]);

        return to_route('contact.create');
    }
}
