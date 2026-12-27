<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\ReferenceDataController;
use App\Http\Controllers\Admin\RemovedRecordController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminController::class)->name('index');

    Route::get('items', ItemController::class)->name('items.index');

    Route::resource('users', UserController::class)->only(['index', 'edit', 'update', 'destroy']);

    Route::post('users/{user}/invitation', [UserController::class, 'invite'])->middleware('throttle:20,1')->name('users.invite');

    Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('applications/review', [ApplicationController::class, 'review'])->name('applications.review');

    Route::resource('roles', RoleController::class)->except('show');

    Route::get('lists/{list}', [ReferenceDataController::class, 'index'])->name('lists.index');
    Route::post('lists/{list}', [ReferenceDataController::class, 'store'])->name('lists.store');
    Route::put('lists/{list}/{id}', [ReferenceDataController::class, 'update'])->whereNumber('id')->name('lists.update');
    Route::delete('lists/{list}/{id}', [ReferenceDataController::class, 'destroy'])->whereNumber('id')->name('lists.destroy');
    Route::put('lists/{list}/{id}/restore', [ReferenceDataController::class, 'restore'])->whereNumber('id')->name('lists.restore');

    Route::get('removed', [RemovedRecordController::class, 'index'])->name('removed.index');
    Route::put('removed/events/{event}', [RemovedRecordController::class, 'restoreEvent'])->withTrashed()->name('removed.events.restore');
    Route::put('removed/items/{item}', [RemovedRecordController::class, 'restoreItem'])->withTrashed()->name('removed.items.restore');

    Route::get('reports', [ReportController::class, 'show'])->name('reports.show');
    Route::get('reports/download', [ReportController::class, 'download'])->name('reports.download');
});
