<?php

use App\Enums\PolicyPage;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\ClaimAccountController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventCardsController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventItemController;
use App\Http\Controllers\EventMessageController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemNoteController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\RepairerController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\WalkInController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

Route::get('policies', [PolicyController::class, 'index'])->name('policies.index');
Route::get('{policy}', [PolicyController::class, 'show'])
    ->whereIn('policy', array_column(PolicyPage::cases(), 'value'))
    ->name('policies.show');

Route::get('contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');

Route::middleware('signed')->group(function () {
    Route::get('welcome/{user}/{hash}', [ClaimAccountController::class, 'show'])->name('account.claim');
    Route::post('welcome/{user}/{hash}', [ClaimAccountController::class, 'store'])->middleware('throttle:10,1')->name('account.claim.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('items', ItemController::class)->whereNumber('item');
    Route::post('items/{item}/bookings', [BookingController::class, 'store'])->name('items.bookings.store');
    Route::delete('items/{item}/bookings/{event}', [BookingController::class, 'destroy'])->withoutScopedBindings()->name('items.bookings.destroy');

    Route::post('items/{item}/notes', ItemNoteController::class)->name('items.notes.store');
    Route::scopeBindings()->group(function () {
        Route::put('items/{item}/notes/{note}', [NoteController::class, 'update'])->name('items.notes.update');
        Route::delete('items/{item}/notes/{note}', [NoteController::class, 'destroy'])->name('items.notes.destroy');
    });

    Route::resource('events', EventController::class)->except(['index', 'show'])->whereNumber('event');
    Route::put('events/{event}/rsvp', [RsvpController::class, 'update'])->name('events.rsvp.update');
    Route::delete('events/{event}/rsvp', [RsvpController::class, 'destroy'])->name('events.rsvp.destroy');

    Route::get('events/{event}/check-in', [CheckInController::class, 'index'])->name('events.check-in.index');
    Route::put('events/{event}/check-in/{item}', [CheckInController::class, 'store'])->withoutScopedBindings()->name('events.check-in.store');
    Route::delete('events/{event}/check-in/{item}', [CheckInController::class, 'destroy'])->name('events.check-in.destroy');
    Route::get('events/{event}/walk-in', [WalkInController::class, 'create'])->name('events.walk-in.create');
    Route::post('events/{event}/walk-in', [WalkInController::class, 'store'])->name('events.walk-in.store');
    Route::get('events/{event}/items', EventItemController::class)->name('events.items.index');
    Route::put('events/{event}/items/{item}/repairer', RepairerController::class)->name('events.items.repairer');
    Route::get('events/{event}/messages', [EventMessageController::class, 'index'])->name('events.messages.index');
    Route::post('events/{event}/messages', [EventMessageController::class, 'store'])->middleware('throttle:10,60')->name('events.messages.store');
    Route::get('events/{event}/cards', EventCardsController::class)->name('events.cards');
});

// Addresses from the previous version of the site.
Route::redirect('user/profile', '/settings/profile');
Route::redirect('terms-of-service', '/policies');
Route::redirect('events/{event}/checkin', '/events/{event}/check-in')->whereNumber('event');

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

// Runs the web middleware for unknown addresses too, so the error page works.
Route::fallback(fn () => abort(404));
