<?php

use App\Enums\PolicyPage;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\RsvpController;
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

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('items', ItemController::class)->whereNumber('item');
    Route::post('items/{item}/bookings', [BookingController::class, 'store'])->name('items.bookings.store');
    Route::delete('items/{item}/bookings/{event}', [BookingController::class, 'destroy'])->withoutScopedBindings()->name('items.bookings.destroy');

    Route::put('events/{event}/rsvp', [RsvpController::class, 'update'])->name('events.rsvp.update');
    Route::delete('events/{event}/rsvp', [RsvpController::class, 'destroy'])->name('events.rsvp.destroy');
});

// Addresses from the previous version of the site.
Route::redirect('user/profile', '/settings/profile');

require __DIR__.'/settings.php';
